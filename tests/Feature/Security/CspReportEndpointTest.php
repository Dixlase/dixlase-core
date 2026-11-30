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

namespace Tests\Feature\Security;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The CSP report endpoint is driven by the browser, not by us: one report is
 * posted per blocked load, so a page whose third-party widget requests a
 * blocked asset can post several a second for as long as it stays open.
 *
 * These pin the three things that bound that (#1138): a report the channel
 * would not write is refused before any work is done for it, identical
 * reports are accepted once per window, and discarding is never silent.
 */
class CspReportEndpointTest extends TestCase
{
    private string $logPath;

    protected function setUp(): void
    {
        parent::setUp();

        // A log of our own, under the testing directory -- never the real
        // storage/logs, and never a tracked path.
        $this->logPath = storage_path('framework/testing/csp-'.uniqid().'.log');
        File::ensureDirectoryExists(dirname($this->logPath));

        $this->useChannelLevel('warning');

        config([
            'csp.log_violations' => true,
            'csp.log_channel' => 'csp',
            'csp.dev_tool_patterns' => [],
            'csp.report_dedupe_seconds' => 60,
            'csp.report_summary_minutes' => 5,
        ]);

        Cache::flush();
    }

    protected function tearDown(): void
    {
        File::delete($this->logPath);
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * A real Monolog channel, so the controller's "would this be written?"
     * question is answered by the same thing that answers it in production.
     */
    private function useChannelLevel(string $level): void
    {
        config(['logging.channels.csp' => [
            'driver' => 'single',
            'path' => $this->logPath,
            'level' => $level,
        ]]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function sendReport(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        $report = array_merge([
            'document-uri' => 'https://example.test/page',
            'violated-directive' => 'font-src',
            'blocked-uri' => 'https://cdn.example.test/f.woff2',
        ], $overrides);

        return $this->call(
            'POST',
            '/csp-report',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/csp-report'],
            json_encode(['csp-report' => $report])
        );
    }

    private function logContents(): string
    {
        return File::exists($this->logPath) ? File::get($this->logPath) : '';
    }

    public function test_a_report_the_channel_would_not_write_is_refused_before_any_work(): void
    {
        $this->sendReport()
            ->assertOk()
            ->assertJson(['status' => 'below_log_level']);

        $this->assertSame('', $this->logContents(), 'an info-level violation must not be written');
    }

    public function test_a_script_src_report_is_still_accepted_and_logged(): void
    {
        $this->sendReport(['violated-directive' => 'script-src', 'blocked-uri' => 'https://cdn.evil.test/x.js'])
            ->assertOk()
            ->assertJson(['status' => 'received']);

        $this->assertStringContainsString('CSP Violation', $this->logContents());
        $this->assertStringContainsString('script-src', $this->logContents());
    }

    public function test_lowering_the_channel_level_widens_what_is_accepted(): void
    {
        $this->useChannelLevel('info');

        $this->sendReport()
            ->assertOk()
            ->assertJson(['status' => 'received']);

        $this->assertStringContainsString('font-src', $this->logContents());
    }

    public function test_an_identical_report_inside_the_window_is_a_duplicate(): void
    {
        $report = ['violated-directive' => 'script-src', 'blocked-uri' => 'https://cdn.evil.test/x.js'];

        $this->sendReport($report)->assertJson(['status' => 'received']);
        $this->sendReport($report)->assertJson(['status' => 'duplicate']);
        $this->sendReport($report)->assertJson(['status' => 'duplicate']);
    }

    public function test_a_different_blocked_uri_is_not_a_duplicate(): void
    {
        $this->sendReport(['violated-directive' => 'script-src', 'blocked-uri' => 'https://cdn.evil.test/a.js'])
            ->assertJson(['status' => 'received']);

        $this->sendReport(['violated-directive' => 'script-src', 'blocked-uri' => 'https://cdn.evil.test/b.js'])
            ->assertJson(['status' => 'received']);
    }

    public function test_a_different_document_is_not_a_duplicate(): void
    {
        $base = ['violated-directive' => 'script-src', 'blocked-uri' => 'https://cdn.evil.test/x.js'];

        $this->sendReport($base + ['document-uri' => 'https://example.test/one'])
            ->assertJson(['status' => 'received']);

        $this->sendReport($base + ['document-uri' => 'https://example.test/two'])
            ->assertJson(['status' => 'received']);
    }

    public function test_deduplication_can_be_turned_off(): void
    {
        config(['csp.report_dedupe_seconds' => 0]);

        $report = ['violated-directive' => 'script-src', 'blocked-uri' => 'https://cdn.evil.test/x.js'];

        $this->sendReport($report)->assertJson(['status' => 'received']);
        $this->sendReport($report)->assertJson(['status' => 'received']);
    }

    public function test_discarded_reports_are_summarised_once_the_window_closes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00'));

        // Three reports the channel will not write. Distinct, so the
        // deduplication does not account for them instead.
        foreach (['a', 'b', 'c'] as $name) {
            $this->sendReport(['blocked-uri' => 'https://cdn.example.test/'.$name.'.woff2'])
                ->assertJson(['status' => 'below_log_level']);
        }

        $this->assertSame('', $this->logContents(), 'nothing is written while the window is open');

        // The next window: the first report through it flushes the last one.
        Carbon::setTestNow(Carbon::parse('2026-11-30 12:05:01'));

        $this->sendReport(['blocked-uri' => 'https://cdn.example.test/d.woff2'])
            ->assertJson(['status' => 'below_log_level']);

        $log = $this->logContents();

        $this->assertStringContainsString('reports discarded', $log);
        $this->assertStringContainsString('"discarded":3', $log);
        $this->assertStringContainsString('font-src', $log);
    }

    public function test_the_summary_is_written_once_for_a_window(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00'));

        $this->sendReport()->assertJson(['status' => 'below_log_level']);

        Carbon::setTestNow(Carbon::parse('2026-11-30 12:05:01'));

        foreach (['x', 'y', 'z'] as $name) {
            $this->sendReport(['blocked-uri' => 'https://cdn.example.test/'.$name.'.woff2']);
        }

        $this->assertSame(
            1,
            substr_count($this->logContents(), 'reports discarded'),
            'one summary line per closed window, however many reports arrive after it'
        );
    }

    public function test_the_summary_can_be_turned_off(): void
    {
        config(['csp.report_summary_minutes' => 0]);

        Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00'));
        $this->sendReport()->assertJson(['status' => 'below_log_level']);

        Carbon::setTestNow(Carbon::parse('2026-11-30 12:05:01'));
        $this->sendReport()->assertJson(['status' => 'below_log_level']);

        $this->assertStringNotContainsString('reports discarded', $this->logContents());
    }

    public function test_the_endpoint_carries_a_throttle(): void
    {
        $middleware = app('router')->getRoutes()->getByName('csp.report')->gatherMiddleware();

        $this->assertNotEmpty(
            array_filter($middleware, fn ($m) => is_string($m) && str_starts_with($m, 'throttle:')),
            'the report endpoint needs a ceiling: the browser decides the rate, not us'
        );
    }

    public function test_logging_can_still_be_disabled_entirely(): void
    {
        config(['csp.log_violations' => false]);

        $this->sendReport(['violated-directive' => 'script-src'])
            ->assertOk()
            ->assertJson(['status' => 'ignored']);

        $this->assertSame('', $this->logContents());
    }

    public function test_an_empty_body_is_answered_without_work(): void
    {
        $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], '')
            ->assertOk()
            ->assertJson(['status' => 'empty']);
    }
}
