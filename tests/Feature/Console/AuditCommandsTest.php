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

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\AuditLog;
use App\Services\Audit\AuditLogFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The dls:audit:list / export commands (#1422).
 */
class AuditCommandsTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/audit-export-'.uniqid());
        File::ensureDirectoryExists($this->dir);

        $this->entry('member.created', AuditLog::CATEGORY_ACCOUNT, 'alice', now()->subDays(2));
        $this->entry('settings.updated', AuditLog::CATEGORY_SYSTEM, 'bob', now()->subDay(), AuditLog::SEVERITY_WARNING);
        $this->entry('member.deleted', AuditLog::CATEGORY_ACCOUNT, 'alice', now());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_list_gives_the_newest_first_and_filters(): void
    {
        Artisan::call('dls:audit:list', ['--json' => true]);
        $out = json_decode(Artisan::output(), true);
        $this->assertSame(3, $out['total']);
        $this->assertSame(['member.deleted', 'settings.updated', 'member.created'], array_column($out['entries'], 'action'));
        $this->assertSame(['note' => 'member.deleted'], $out['entries'][0]['context']);

        Artisan::call('dls:audit:list', ['--category' => 'account', '--actor' => 'ali', '--limit' => 1, '--json' => true]);
        $out = json_decode(Artisan::output(), true);
        $this->assertSame(2, $out['total']);
        $this->assertCount(1, $out['entries']);

        Artisan::call('dls:audit:list', ['--severity' => 'warning', '--json' => true]);
        $this->assertSame(['settings.updated'], array_column(json_decode(Artisan::output(), true)['entries'], 'action'));

        Artisan::call('dls:audit:list', ['--from' => now()->subDay()->format('Y-m-d'), '--json' => true]);
        $this->assertSame(2, json_decode(Artisan::output(), true)['total']);

        $this->assertSame(1, Artisan::call('dls:audit:list', ['--from' => 'yesterday']));
    }

    public function test_csv_export_has_the_admin_panel_columns(): void
    {
        $path = $this->dir.'/audit.csv';
        $this->assertSame(0, Artisan::call('dls:audit:export', ['--action' => 'member.created', '--output' => $path]));

        $csv = (string) file_get_contents($path);
        $this->assertStringStartsWith(chr(0xEF).chr(0xBB).chr(0xBF), $csv);
        $rows = array_map('str_getcsv', array_filter(explode("\n", substr($csv, 3))));
        $this->assertSame(AuditLogFilter::EXPORT_HEADERS, $rows[0]);
        $this->assertCount(2, $rows);
        $this->assertSame('member.created', $rows[1][2]);
    }

    public function test_json_export_goes_to_the_standard_output(): void
    {
        $this->assertSame(0, Artisan::call('dls:audit:export', ['--format' => 'json', '--category' => 'account']));
        $entries = json_decode(Artisan::output(), true);

        $this->assertSame(['member.deleted', 'member.created'], array_column($entries, 'action'));
    }

    public function test_bad_options_are_refused(): void
    {
        $this->assertSame(1, Artisan::call('dls:audit:export', ['--format' => 'xml']));
        $this->assertSame(1, Artisan::call('dls:audit:export', ['--output' => $this->dir.'/missing/audit.csv']));
        $this->assertSame(1, Artisan::call('dls:audit:export', ['--to' => '31/12/2026']));
    }

    private function entry(string $action, string $category, string $actor, \DateTimeInterface $at, string $severity = AuditLog::SEVERITY_INFO): void
    {
        AuditLog::create([
            'occurred_at' => $at,
            'severity' => $severity,
            'outcome' => AuditLog::OUTCOME_SUCCESS,
            'category' => $category,
            'action' => $action,
            'actor_name' => $actor,
            'ip_address' => '192.0.2.10',
            'context' => ['note' => $action],
        ]);
    }
}
