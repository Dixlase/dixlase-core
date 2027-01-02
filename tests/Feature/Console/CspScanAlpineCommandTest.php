<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * dls:csp:scan-alpine reports what the strict Alpine build refuses, and
 * nothing it accepts. The rules follow @alpinejs/csp 3.17's parser, which
 * accepts object literals but refuses arrows, globals, `??` and the like.
 */
class CspScanAlpineCommandTest extends TestCase
{
    private ?string $fixtureDir = null;

    protected function tearDown(): void
    {
        if ($this->fixtureDir !== null && File::isDirectory(base_path($this->fixtureDir))) {
            File::deleteDirectory(base_path($this->fixtureDir));
        }

        parent::tearDown();
    }

    /**
     * Write one Blade view under a throwaway directory and scan it to JSON
     *
     * @return array<int, array<string, mixed>>
     */
    private function scanView(string $blade): array
    {
        $this->fixtureDir = 'storage/framework/testing/scan-alpine-'.uniqid();
        File::ensureDirectoryExists(base_path($this->fixtureDir));
        File::put(base_path($this->fixtureDir.'/view.blade.php'), $blade);

        $json = $this->fixtureDir.'/ledger.json';
        $this->artisan('dls:csp:scan-alpine', ['--path' => $this->fixtureDir, '--json' => $json])
            ->assertExitCode(0);

        return json_decode((string) file_get_contents(base_path($json)), true)['findings'];
    }

    public function test_command_runs_and_prints_summary(): void
    {
        $this->artisan('dls:csp:scan-alpine', ['--scope' => 'core'])
            ->assertExitCode(0)
            ->expectsOutputToContain('Alpine expressions the strict build refuses')
            ->expectsOutputToContain('Total findings:');
    }

    public function test_unknown_scope_fails_gracefully(): void
    {
        $this->artisan('dls:csp:scan-alpine', ['--scope' => 'nope'])
            ->assertExitCode(1)
            ->expectsOutputToContain("No scan roots resolved for scope 'nope'.");
    }

    /**
     * The CI gate: core's views hold nothing the strict build refuses
     */
    public function test_core_views_hold_nothing_the_strict_build_refuses(): void
    {
        $this->artisan('dls:csp:scan-alpine', ['--scope' => 'core', '--fail-on' => 0, '-v' => true])
            ->assertExitCode(0);
    }

    public function test_accepted_expressions_are_not_reported(): void
    {
        $findings = $this->scanView(<<<'BLADE'
            <div x-data="{ open: false, nested: { a: 1 } }">
                <button type="button" :class="{ 'opacity-50': !open, active: open }" @click="open = !open">Toggle</button>
                <button type="button" @click="$dispatch('picked', { id: 1 })">Pick</button>
                <button type="button" @click="$openModal('deleteModal')">Delete</button>
                <button type="button" @click="closeModal()">Close (a component method)</button>
                <span x-text="open ? 'Yes' : 'No'" x-show="items.includes(2) && open"></span>
                <x-form-button xClick="save()" :label="__('Save')" :disabled="$locked ?? false" />
                <div :class="{ '{{ $activeClass }}': @if($flag) open @else false @endif }"></div>
                <x-form-text name="n" ::disabled="!enabled" :x-bind:disabled="$locked ? null : '!enabled'" />
                <button type="button" @click="download(@js($theme['directory']))">Get</button>
            </div>
            BLADE);

        $this->assertSame([], $findings);
    }

    public function test_refused_constructs_are_reported_with_their_reason(): void
    {
        $findings = $this->scanView(<<<'BLADE'
            <button type="button" @click="items.forEach(i => i.done = true)">A</button>
            <span x-text="`Hi ${name}`"></span>
            <button type="button" @click="window.location.href = url">B</button>
            <span x-text="user?.name ?? ''"></span>
            <button type="button" @click="count += 1">C</button>
            <button type="button" @click="open = true; count = 0">D</button>
            <span x-show="typeof value === 'string'"></span>
            <div x-data="{ open: false, toggle() { this.open = !this.open } }"></div>
            <div x-html="content"></div>
            <x-form-button xClick="openModal('confirm')" label="E" />
            <x-form-button :xClick="'openModal(\'delete-' . $id . '\')'" label="F" />
            <x-form-text name="n" ::disabled="$disabled ? null : '!enabled'" />
            BLADE);

        $reasons = array_map(fn (array $f): string => $f['line'].':'.implode(',', $f['reasons']), $findings);

        $this->assertSame([
            '1:arrow-function',
            '2:template-literal',
            '3:global',
            '4:nullish-or-optional-chaining',
            '5:compound-assignment',
            '6:multiple-statements',
            '7:typeof',
            '8:method-in-x-data',
            '9:x-html',
            '10:global',
            '11:global',
            '12:unknown-magic',
        ], $reasons);
    }

    public function test_fail_on_zero_fails_on_any_finding(): void
    {
        $this->fixtureDir = 'storage/framework/testing/scan-alpine-'.uniqid();
        File::ensureDirectoryExists(base_path($this->fixtureDir));
        File::put(base_path($this->fixtureDir.'/view.blade.php'), '<button @click="count += 1">A</button>');

        $this->artisan('dls:csp:scan-alpine', ['--path' => $this->fixtureDir])
            ->assertExitCode(0); // no --fail-on: report only

        $this->artisan('dls:csp:scan-alpine', ['--path' => $this->fixtureDir, '--fail-on' => 0])
            ->assertExitCode(1)
            ->expectsOutputToContain('exceed --fail-on threshold');
    }

    public function test_json_option_writes_ledger_file(): void
    {
        $relPath = 'storage/app/private/csp-scan-test-'.uniqid().'.json';
        $absPath = base_path($relPath);

        try {
            $this->artisan('dls:csp:scan-alpine', [
                '--scope' => 'core',
                '--json' => $relPath,
            ])->assertExitCode(0);

            $this->assertFileExists($absPath);

            $data = json_decode((string) file_get_contents($absPath), true);
            $this->assertIsArray($data);
            $this->assertArrayHasKey('total', $data);
            $this->assertArrayHasKey('findings', $data);
            $this->assertArrayHasKey('generated_at', $data);
        } finally {
            if (file_exists($absPath)) {
                unlink($absPath);
            }
        }
    }
}
