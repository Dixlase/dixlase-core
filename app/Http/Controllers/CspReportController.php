<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
 *       published by the Free Software Foundation, together with the
 *       Dixlase Plugin and Theme Exception (see
 *       LICENSE-EXCEPTIONS for full exception terms); or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *       (see LICENSE-COMMERCIAL, or contact info@dixlase.org).
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the AGPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Http\Controllers;

use App\Models\SecuritySetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Log\Logger as LogChannel;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Monolog\Logger as MonologLogger;

/**
 * CSP Report Controller
 *
 * Controller for receiving and processing CSP violation reports
 * Receives CSP violation reports from browsers and logs them
 */
class CspReportController extends Controller
{
    /**
     * Whether dev-tool violations are excluded, resolved once per request.
     */
    protected ?bool $excludeDevToolsCache = null;

    /**
     * Exclusion patterns for development tools
     * Vite dev server, Windsurf/MCP browser preview, etc.
     */
    protected array $devToolPatterns = [
        // Windsurf/MCP browser logger
        'browser-logger',
        'browser-logger-active',
        '_boost',
        // Vite dev server
        '@vite',
        'vite/client',
        '@react-refresh',
        'hot-update',
        ':5173',            // Default Vite port (sandbox / fresh setup)
        // Operator-specific dev-server ports come from config('csp.dev_tool_patterns')
        // (the CSP_DEV_TOOL_PATTERNS env var), merged in isDevToolViolation().
        'node_modules/.vite',
        'node_modules/vite',
        // Other development tools
        'webpack-dev-server',
        '__webpack_hmr',
        'livereload',
        'browser-sync',
    ];

    /**
     * Receive CSP violation report
     */
    public function report(Request $request): JsonResponse
    {
        // Do nothing if logging is disabled
        if (! config('csp.log_violations', true)) {
            return $this->answer('ignored');
        }

        // Get report data
        $report = $this->parseReport($request);

        if (empty($report)) {
            return $this->answer('empty');
        }

        // Decide the level before doing any further work.
        //
        // determineLogLevel() returns `info` for every directive except
        // script-src and the eval-class patterns, and the `csp` channel is
        // configured at `warning`, so most reports were never going to be
        // written. The level used to be decided last -- after a database read
        // in isDevToolViolation() and after the whole log array had been
        // built -- which meant a font-src violation cost a full framework
        // request and a query to produce nothing at all. A page whose
        // third-party widget requests a blocked asset posts one report per
        // blocked load, so that was measured at 5-12 requests a second for as
        // long as the page stayed open. #1138
        $level = $this->determineLogLevel([
            'violated_directive' => $this->directive($report),
            'blocked_uri' => $this->blockedUri($report),
        ]);

        if (! $this->channelWrites($level)) {
            $this->noteDiscarded($report, 'below_log_level');

            return $this->answer('below_log_level');
        }

        // Identical reports inside the window cost one cache read each.
        if ($this->isDuplicate($report)) {
            $this->noteDiscarded($report, 'duplicate');

            return $this->answer('duplicate');
        }

        // Exclude development tool related violations
        if ($this->isDevToolViolation($report)) {
            return $this->answer('excluded_dev_tool');
        }

        // Log to file
        $this->logViolation($report, $request, $level);

        return $this->answer('received');
    }

    /**
     * The endpoint's response. Always 200: a report sink tells a browser
     * nothing, and a failing status would only make it retry.
     */
    protected function answer(string $status): JsonResponse
    {
        return response()->json(['status' => $status]);
    }

    /**
     * The violated directive, however the report spells it.
     *
     * Read through here rather than inline so the level decided in report()
     * and the level logged by logViolation() cannot drift apart.
     */
    protected function directive(array $report): string
    {
        return (string) ($report['violated-directive'] ?? $report['effectiveDirective'] ?? 'unknown');
    }

    /**
     * The blocked URI, however the report spells it.
     */
    protected function blockedUri(array $report): string
    {
        return (string) ($report['blocked-uri'] ?? $report['blockedURL'] ?? 'unknown');
    }

    /**
     * Whether the configured channel would actually write this level.
     *
     * Asking the channel rather than reading a second copy of the threshold
     * keeps the two in step: raising CSP_LOG_LEVEL widens what is logged and
     * what is accepted here in one move.
     */
    protected function channelWrites(string $level): bool
    {
        try {
            $channel = Log::channel(config('csp.log_channel', 'csp'));

            // Only Laravel's own channel wrapper exposes the Monolog logger,
            // and only Monolog can answer whether a level is handled. Anything
            // else -- a channel swapped for a test double, a PSR logger from a
            // package -- cannot be asked, so the report is kept.
            if ($channel instanceof LogChannel) {
                $logger = $channel->getLogger();

                if ($logger instanceof MonologLogger) {
                    return $logger->isHandling($level);
                }
            }
        } catch (\Throwable $e) {
            // A channel that cannot be resolved is not a reason to drop a
            // report -- fall through and keep it.
        }

        return true;
    }

    /**
     * Whether an identical report has already been accepted in this window.
     *
     * Keyed on what makes a report the same occurrence rather than the same
     * text: the directive, what was blocked, and the document it happened in.
     */
    protected function isDuplicate(array $report): bool
    {
        $window = (int) config('csp.report_dedupe_seconds', 60);

        if ($window <= 0) {
            return false;
        }

        $key = 'csp-report:seen:'.sha1(implode("\0", [
            $this->directive($report),
            $this->blockedUri($report),
            (string) ($report['document-uri'] ?? $report['documentURL'] ?? ''),
        ]));

        try {
            // add() is atomic, so the first report of a kind is kept and the
            // repeats inside the window are refused without a race.
            return ! Cache::add($key, true, $window);
        } catch (\Throwable $e) {
            // Without a usable cache, keep every report rather than none.
            return false;
        }
    }

    /**
     * Count a discarded report, and write one line per window describing them.
     *
     * The point is that discarding is never silent. Before this, a flood of
     * `info` reports left no trace anywhere -- not even an empty log file --
     * so someone looking for the cause of the load read an empty CSP log and
     * concluded there were no violations.
     */
    protected function noteDiscarded(array $report, string $reason): void
    {
        $minutes = (int) config('csp.report_summary_minutes', 5);

        if ($minutes <= 0) {
            return;
        }

        $seconds = $minutes * 60;
        $bucket = intdiv(now()->getTimestamp(), $seconds);

        try {
            $this->flushDiscardSummary($bucket, $seconds);

            $prefix = 'csp-report:discarded:'.$bucket;

            Cache::add($prefix.':count', 0, $seconds * 3);
            $count = Cache::increment($prefix.':count');

            // Keep the first one as the example the summary will name.
            if ($count === 1 || $count === false) {
                Cache::put($prefix.':sample', [
                    'reason' => $reason,
                    'directive' => $this->directive($report),
                    'blocked_uri' => $this->blockedUri($report),
                ], $seconds * 3);
            }
        } catch (\Throwable $e) {
            // Bookkeeping must never fail a report.
        }
    }

    /**
     * Write the summary for the window that has just closed.
     *
     * At `warning`, so the channel's own threshold does not swallow the one
     * line whose job is to report the swallowing.
     */
    protected function flushDiscardSummary(int $currentBucket, int $seconds): void
    {
        $prefix = 'csp-report:discarded:'.($currentBucket - 1);

        // One writer per window.
        if (! Cache::add($prefix.':flushed', true, $seconds * 3)) {
            return;
        }

        $count = (int) Cache::get($prefix.':count', 0);

        if ($count === 0) {
            return;
        }

        $sample = Cache::get($prefix.':sample', []);

        Log::channel(config('csp.log_channel', 'csp'))->warning('CSP Report: reports discarded', [
            'discarded' => $count,
            'window_seconds' => $seconds,
            'first_reason' => $sample['reason'] ?? null,
            'first_directive' => $sample['directive'] ?? null,
            'first_blocked_uri' => $sample['blocked_uri'] ?? null,
        ]);

        Cache::forget($prefix.':count');
        Cache::forget($prefix.':sample');
    }

    /**
     * Determine if violation is related to development tools
     */
    protected function isDevToolViolation(array $report): bool
    {
        // Return false if exclusion is disabled in settings
        if (! $this->excludeDevTools()) {
            return false;
        }

        // Fields to check
        $fieldsToCheck = [
            $report['blocked-uri'] ?? $report['blockedURL'] ?? '',
            $report['source-file'] ?? $report['sourceFile'] ?? '',
            $report['script-sample'] ?? '',
        ];

        // Core ships generic patterns; operators add their own dev-server ports
        // or markers through config('csp.dev_tool_patterns').
        $patterns = array_merge($this->devToolPatterns, (array) config('csp.dev_tool_patterns', []));

        foreach ($fieldsToCheck as $field) {
            if (empty($field)) {
                continue;
            }

            foreach ($patterns as $pattern) {
                if ($pattern !== '' && stripos($field, (string) $pattern) !== false) {
                    return true;
                }
            }
        }

        // Exclude inline script violations in local environment
        // Scripts injected by Windsurf/MCP are reported as blocked_uri=inline
        if ($this->isLocalDevInlineViolation($report)) {
            return true;
        }

        return false;
    }

    /**
     * Whether dev-tool violations are excluded, read once per request.
     *
     * The setting used to be read on every call, so every report reached the
     * database -- including the ones the channel was never going to write.
     */
    protected function excludeDevTools(): bool
    {
        if ($this->excludeDevToolsCache !== null) {
            return $this->excludeDevToolsCache;
        }

        try {
            return $this->excludeDevToolsCache = (bool) SecuritySetting::get('csp_exclude_dev_tools', true);
        } catch (\Exception $e) {
            // Exclude by default when the database is not configured.
            return $this->excludeDevToolsCache = true;
        }
    }

    /**
     * Determine if violation is an inline script violation in development environment
     * Detect browser-logger scripts injected by Windsurf/MCP, etc.
     */
    protected function isLocalDevInlineViolation(array $report): bool
    {
        // False in production (local and staging only)
        if (app()->environment('production')) {
            return false;
        }

        $blockedUri = $report['blocked-uri'] ?? $report['blockedURL'] ?? '';
        $directive = $report['violated-directive'] ?? $report['effectiveDirective'] ?? '';
        $sourceFile = $report['source-file'] ?? $report['sourceFile'] ?? '';

        // Whether it is an inline script violation
        if ($blockedUri !== 'inline') {
            return false;
        }

        // Only target script-src related violations
        if (! str_contains($directive, 'script-src')) {
            return false;
        }

        // Exclude only if source-file matches development tool related patterns
        foreach ($this->devToolPatterns as $pattern) {
            if (stripos($sourceFile, $pattern) !== false) {
                return true;
            }
        }

        // Record inline violations other than development tool related ones
        return false;
    }

    /**
     * Parse report
     */
    protected function parseReport(Request $request): array
    {
        $content = $request->getContent();

        if (empty($content)) {
            return [];
        }

        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::channel(config('csp.log_channel', 'csp'))->warning('CSP Report: Invalid JSON received', [
                'content' => substr($content, 0, 500),
            ]);

            return [];
        }

        // CSP Report format (csp-report key)
        if (isset($data['csp-report'])) {
            return $data['csp-report'];
        }

        // Reporting API format (array)
        if (is_array($data) && isset($data[0]['body'])) {
            return $data[0]['body'];
        }

        return $data;
    }

    /**
     * Log violation
     */
    protected function logViolation(array $report, Request $request, ?string $level = null): void
    {
        $channel = config('csp.log_channel', 'csp');

        // Extract important information
        $logData = [
            'violated_directive' => $this->directive($report),
            'blocked_uri' => $this->blockedUri($report),
            'document_uri' => $report['document-uri'] ?? $report['documentURL'] ?? 'unknown',
            'source_file' => $report['source-file'] ?? $report['sourceFile'] ?? null,
            'line_number' => $report['line-number'] ?? $report['lineNumber'] ?? null,
            'column_number' => $report['column-number'] ?? $report['columnNumber'] ?? null,
            'original_policy' => $report['original-policy'] ?? $report['originalPolicy'] ?? null,
            'disposition' => $report['disposition'] ?? null,
            'status_code' => $report['status-code'] ?? $report['statusCode'] ?? null,
            'referrer' => $report['referrer'] ?? null,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        // Remove null items
        $logData = array_filter($logData, fn ($v) => $v !== null);

        // report() decides this before doing any work, so a report the channel
        // will not write never reaches here. Recomputing it when it was not
        // passed keeps this method usable on its own.
        $level ??= $this->determineLogLevel($logData);

        Log::channel($channel)->log($level, 'CSP Violation', $logData);
    }

    /**
     * Determine log level
     */
    protected function determineLogLevel(array $logData): string
    {
        $directive = $logData['violated_directive'] ?? '';
        $blockedUri = $logData['blocked_uri'] ?? '';

        // Dangerous violation patterns
        $criticalPatterns = [
            'eval',
            'unsafe-inline',
            'data:',
        ];

        foreach ($criticalPatterns as $pattern) {
            if (str_contains($directive, $pattern) || str_contains($blockedUri, $pattern)) {
                return 'error';
            }
        }

        // script-src violations are warning level
        if (str_contains($directive, 'script-src')) {
            return 'warning';
        }

        // Others are info level
        return 'info';
    }
}
