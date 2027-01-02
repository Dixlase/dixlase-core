<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3, as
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
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Finder\Finder;

/**
 * Finds the Alpine expressions in Blade views that the strict
 * build (@alpinejs/csp) refuses.
 *
 * The strict build evaluates directive expressions with its own parser
 * instead of new Function(). As of @alpinejs/csp 3.17 that parser accepts
 * object and array literals, property reads, method calls on component
 * data, `=` assignment, `++`, `!`, ternaries, `&&` / `||`, string
 * concatenation and Alpine's magics. It refuses:
 *   - arrow functions, `function`, `new`, template literals, spread
 *   - `typeof`, `instanceof`, `??`, `?.`, compound assignment (`+=`)
 *   - more than one statement (`;`) and statements such as `if` / `return`
 *   - any bare global (`window`, `document`, `console`, `JSON`, `Math` ...):
 *     only component data and magics are in scope
 *   - methods written inside an `x-data="{ ... }"` literal
 *   - `x-html`, which the strict build does not provide
 *   - a `$name` that is not a magic (usually a PHP variable written behind
 *     Blade's `::` escape, which Alpine then cannot resolve)
 *
 * A refusal is only a console warning at runtime, so the control silently
 * does nothing. This command reports each expression that would be refused.
 * It reports nothing else: an object literal that works is not a finding.
 *
 * It is heuristic (regex-based): Blade echoes and directives are stripped
 * first, so PHP inside an attribute value is not mistaken for JavaScript.
 * The browser console is the final word.
 */
class CspScanAlpine extends Command
{
    protected $signature = 'dls:csp:scan-alpine
        {--json= : Path to write JSON ledger output}
        {--fail-on= : Exit with non-zero when the number of findings exceeds this number (0 = fail on any finding)}
        {--scope=all : Scan scope: all, core, plugins, themes}
        {--path= : Scan this directory instead of a scope (relative to the project root)}';

    protected $description = 'Find Alpine.js expressions in Blade views that the strict build (@alpinejs/csp) refuses';

    /**
     * Globals a directive expression cannot reach under the strict build.
     * `confirm`, `alert` and `prompt` are left out: components define
     * methods with those names, which are in scope.
     */
    private const GLOBALS = [
        'window', 'document', 'console', 'JSON', 'Math', 'Date', 'Number',
        'String', 'Object', 'Array', 'Boolean', 'parseInt', 'parseFloat',
        'isNaN', 'encodeURIComponent', 'decodeURIComponent', 'setTimeout',
        'setInterval', 'clearTimeout', 'clearInterval', 'location',
        'navigator', 'localStorage', 'sessionStorage', 'fetch', 'Promise',
        'history', 'Intl', 'URL', 'FormData',
    ];

    /**
     * Magics a directive expression can use: Alpine's own, and the ones core
     * registers (resources/src/common/js/alpine-csp-bridge.js, and `$t` in
     * the content editor). Any other `$name` left in an attribute after the
     * Blade is stripped is usually a PHP variable that was never evaluated,
     * e.g. written behind Blade's `::` escape.
     */
    private const MAGICS = [
        'el', 'refs', 'store', 'watch', 'dispatch', 'nextTick', 'root',
        'data', 'id', 'event', 'persist',
        'openModal', 'closeModal', 'openMediaSelector', 'closeMediaSelector',
        'confirmMediaSelection', 'removeMediaPreview', 'sendVerificationEmail',
        'previewMaintenance', 'newTabPreview', 't',
    ];

    /**
     * Attributes whose value Alpine evaluates: x-* directives, @event and
     * :binding shorthands, and the camel-case props (xClick, xModel, xShow
     * ...) core's form components forward to Alpine. Values may span
     * several lines.
     */
    private const ATTRIBUTE_PATTERN = '/(?<![\w\-])(:?x[A-Z][a-zA-Z]*|x-data|x-init|x-show|x-text|x-html|x-effect|x-model(?:\.[\w.]+)?|x-if|x-bind:[\w.\-]+|x-on:[\w.\-]+|@[\w.\-:]+|:[a-zA-Z][\w.\-]*)\s*=\s*"([^"]*)"/s';

    public function handle(): int
    {
        $path = $this->option('path');
        $scope = $path ? 'path' : (string) $this->option('scope');
        $roots = $path ? ['path' => base_path($path)] : $this->resolveRoots($scope);

        if (empty($roots)) {
            $this->error("No scan roots resolved for scope '{$scope}'.");

            return self::FAILURE;
        }

        $findings = [];
        foreach ($roots as $label => $dir) {
            if (! is_dir($dir)) {
                continue;
            }

            $finder = Finder::create()
                ->files()
                ->in($dir)
                ->name('*.blade.php')
                ->sortByName();

            foreach ($finder as $file) {
                $relPath = str_replace(base_path().'/', '', $file->getPathname());
                $findings = array_merge(
                    $findings,
                    $this->scanFile($relPath, $file->getContents(), $label)
                );
            }
        }

        $this->renderSummary($findings);
        $this->renderTable($findings);

        if ($jsonPath = $this->option('json')) {
            $payload = json_encode([
                'generated_at' => now()->toIso8601String(),
                'scope' => $scope,
                'total' => count($findings),
                'findings' => $findings,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

            if ($payload === false) {
                $this->error('JSON encoding failed: '.json_last_error_msg());

                return self::FAILURE;
            }

            file_put_contents(base_path($jsonPath), $payload);
            $this->info("JSON ledger written to: {$jsonPath}");
        }

        $failOn = $this->option('fail-on');
        if ($failOn !== null && $failOn !== '' && count($findings) > (int) $failOn) {
            $this->error(sprintf(
                'Findings (%d) exceed --fail-on threshold (%d).',
                count($findings),
                (int) $failOn
            ));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, string> map of label => absolute path
     */
    private function resolveRoots(string $scope): array
    {
        $coreViews = base_path('resources/views');
        $pluginsRoot = base_path('plugins');
        $themesRoot = base_path('themes');

        $roots = [];

        if (in_array($scope, ['all', 'core'], true)) {
            $roots['core'] = $coreViews;
        }
        if (in_array($scope, ['all', 'plugins'], true) && is_dir($pluginsRoot)) {
            foreach (glob($pluginsRoot.'/*/resources/views', GLOB_ONLYDIR) as $dir) {
                $name = basename(dirname(dirname($dir)));
                $roots["plugin:{$name}"] = $dir;
            }
        }
        if (in_array($scope, ['all', 'themes'], true) && is_dir($themesRoot)) {
            foreach (glob($themesRoot.'/*/resources', GLOB_ONLYDIR) as $dir) {
                $name = basename(dirname($dir));
                $roots["theme:{$name}"] = $dir;
            }
        }

        return $roots;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function scanFile(string $relPath, string $contents, string $sourceLabel): array
    {
        $findings = [];

        if (! preg_match_all(self::ATTRIBUTE_PATTERN, $contents, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return $findings;
        }

        foreach ($matches as $match) {
            [$attr, $offset] = $match[1];
            $expr = $match[2][0];

            $isAlpineProp = (bool) preg_match('/^:?x[A-Z]/', $attr);

            // `<x-foo :bar="$baz">` is a Blade component prop, evaluated by PHP.
            // `::bar` is Blade's escape for a literal Alpine `:bar`, so it stays.
            $isEscapedBinding = $offset > 0 && $contents[$offset - 1] === ':';

            // `<x-foo :x-bind:bar="...">` is a prop PHP evaluates, whose result
            // becomes the Alpine attribute; the PHP source is not JavaScript
            if ($isEscapedBinding && $attr[0] !== ':' && $this->isInsideBladeComponentTag($contents, $offset)) {
                continue;
            }
            if ($attr[0] === ':' && ! $isAlpineProp && ! $isEscapedBinding && $this->isInsideBladeComponentTag($contents, $offset)) {
                continue;
            }

            // `:xClick="'open(\'m-' . $id . '\')'"` builds the expression in
            // PHP: keep the quoted JavaScript, drop the concatenated PHP
            if ($attr[0] === ':' && $isAlpineProp) {
                $expr = $this->javaScriptFromPhpString($expr);
            }

            $reasons = $attr === 'x-html'
                ? ['x-html']
                : $this->refusedConstructs($expr, $attr === 'x-data');

            if ($reasons === []) {
                continue;
            }

            $findings[] = [
                'source' => $sourceLabel,
                'file' => $relPath,
                'line' => substr_count(substr($contents, 0, $offset), "\n") + 1,
                'kind' => $attr,
                'classification' => $reasons[0],
                'reasons' => $reasons,
                'excerpt' => $this->trimExcerpt($expr),
            ];
        }

        return $findings;
    }

    /**
     * The JavaScript a PHP string expression such as
     * 'open(\'m-' . $id . '\')' produces, with each concatenated PHP part
     * replaced by a placeholder
     */
    private function javaScriptFromPhpString(string $php): string
    {
        $php = trim($php);

        if (! preg_match_all("/'((?:\\\\.|[^'\\\\])*)'/s", $php, $parts)) {
            return '0';
        }

        return implode('0', array_map(fn (string $p): string => stripslashes($p), $parts[1]));
    }

    /**
     * Whether the attribute at $offset sits in a `<x-...>` component tag
     */
    private function isInsideBladeComponentTag(string $contents, int $offset): bool
    {
        $tagStart = strrpos(substr($contents, 0, $offset), '<');

        return $tagStart !== false && str_starts_with(substr($contents, $tagStart, 3), '<x-');
    }

    /**
     * The constructs in an expression that the strict build's parser refuses
     *
     * @return array<int, string>
     */
    public function refusedConstructs(string $expr, bool $isXData = false): array
    {
        $js = $this->toJavaScript($expr);
        $reasons = [];

        $checks = [
            'arrow-function' => '/=>/',
            'template-literal' => '/`/',
            'function' => '/\bfunction\b/',
            'new' => '/\bnew\s+[A-Za-z_$]/',
            'typeof' => '/\btypeof\b/',
            'instanceof' => '/\binstanceof\b/',
            'nullish-or-optional-chaining' => '/\?\?|\?\.(?!\d)/',
            'spread' => '/\.\.\./',
            'compound-assignment' => '/(?<![=!<>+\-*\/%&|^])(?:\+|-|\*|\/|%|&&|\|\||&|\||\^)=(?!=)/',
            'multiple-statements' => '/;\s*\S/',
            'statement' => '/(?:^|[^\w$.])(?:if|for|while|return|let|const|var)\b/',
        ];

        foreach ($checks as $reason => $pattern) {
            if (preg_match($pattern, $js)) {
                $reasons[] = $reason;
            }
        }

        $globals = implode('|', self::GLOBALS);
        if (preg_match('/(?<![\w$.\-])(?:'.$globals.')\b(?!\s*:)/', $js)) {
            $reasons[] = 'global';
        }

        if (preg_match_all('/(?<![\w$.])\$([A-Za-z_]\w*)/', $js, $vars)
            && array_diff($vars[1], self::MAGICS) !== []) {
            $reasons[] = 'unknown-magic';
        }

        // Core's window.openModal(id) / closeModal(id). The strict build
        // reaches them only as the magics $openModal / $closeModal. Called
        // without an argument it is a component's own method, which is fine.
        if (preg_match('/(?<![\w$.])(?:openModal|closeModal)\s*\(\s*[^)\s]/', $js)) {
            $reasons[] = 'global';
        }

        if ($isXData && preg_match('/[\w$]\s*\([^)]*\)\s*\{/', $js)) {
            $reasons[] = 'method-in-x-data';
        }

        return $reasons;
    }

    /**
     * Reduce an attribute value to the JavaScript Alpine will see
     *
     * Blade echoes and control directives are replaced with a placeholder,
     * HTML entities are decoded, and string literals are emptied so their
     * contents cannot match a check.
     */
    private function toJavaScript(string $expr): string
    {
        $js = preg_replace([
            '/\{\{.*?\}\}/s',
            '/\{!!.*?!!\}/s',
            '/@(?:if|elseif|unless|isset|empty|foreach|for|auth|can|js|json)\s*\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\)/s',
            '/@(?:else|endif|endunless|endisset|endempty|endforeach|endfor|endauth|endcan)\b/',
        ], '0', $expr) ?? $expr;

        $js = html_entity_decode($js, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace([
            "/'(?:\\\\.|[^'\\\\])*'/s",
            '/"(?:\\\\.|[^"\\\\])*"/s',
        ], "''", $js) ?? $js;
    }

    private function trimExcerpt(string $expr): string
    {
        $expr = preg_replace('/\s+/', ' ', trim($expr));

        // Use mb_substr to avoid breaking multi-byte UTF-8 characters mid-byte,
        // which would produce invalid UTF-8 and crash json_encode.
        return mb_strlen($expr, 'UTF-8') > 80
            ? mb_substr($expr, 0, 77, 'UTF-8').'...'
            : $expr;
    }

    /**
     * @param  array<int, array<string, mixed>>  $findings
     */
    private function renderSummary(array $findings): void
    {
        $byKind = [];
        $byClassification = [];
        $bySource = [];

        foreach ($findings as $f) {
            $byKind[$f['kind']] = ($byKind[$f['kind']] ?? 0) + 1;
            $byClassification[$f['classification']] = ($byClassification[$f['classification']] ?? 0) + 1;
            $bySource[$f['source']] = ($bySource[$f['source']] ?? 0) + 1;
        }

        $this->info('=== Alpine expressions the strict build refuses ===');
        $this->line('Total findings: '.count($findings));
        $this->newLine();

        if (! empty($byClassification)) {
            $this->line('By first refused construct:');
            ksort($byClassification);
            foreach ($byClassification as $k => $n) {
                $this->line(sprintf('  %-20s %5d', $k, $n));
            }
            $this->newLine();
        }

        if (! empty($byKind)) {
            $this->line('By attribute:');
            ksort($byKind);
            foreach ($byKind as $k => $n) {
                $this->line(sprintf('  %-30s %5d', $k, $n));
            }
            $this->newLine();
        }

        if (! empty($bySource)) {
            $this->line('By source:');
            ksort($bySource);
            foreach ($bySource as $k => $n) {
                $this->line(sprintf('  %-30s %5d', $k, $n));
            }
            $this->newLine();
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $findings
     */
    private function renderTable(array $findings): void
    {
        if (empty($findings)) {
            $this->info('Nothing the strict build refuses was found.');

            return;
        }

        // Only render full table for verbose output to avoid drowning the terminal.
        if (! $this->getOutput()->isVerbose()) {
            $this->line('(Run with -v for the full per-finding table, or use --json=path/to/file.json.)');

            return;
        }

        $this->table(
            ['Source', 'File:Line', 'Attribute', 'Refused', 'Excerpt'],
            array_map(fn ($f) => [
                $f['source'],
                $f['file'].':'.$f['line'],
                $f['kind'],
                implode(', ', $f['reasons']),
                $f['excerpt'],
            ], $findings)
        );
    }
}
