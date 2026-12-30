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

use App\Enums\MemberRole;
use App\Models\Member;
use App\Models\PluginVersionHistory;
use App\Models\ThemeVersionHistory;
use App\Repositories\SecuritySettingRepository;
use App\Services\Extension\ExtensionRescanService;
use App\Services\Tailwind\PluginSourceAggregator;
use Database\Seeders\ThemesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Mockery;
use Tests\TestCase;

/**
 * Every install path writes the extension's first version-history row.
 *
 * Regression (dixlase-core#1439): only the admin controllers wrote the
 * `install` row, after running the install command, so an extension
 * installed with dls:plugin:install / dls:theme:install, or the theme the
 * installation wizard registers through ThemesTableSeeder, had no history
 * before its first update. The commands now write it, and the controllers
 * no longer do, so an admin install still records exactly one row.
 *
 * The commands run against a throwaway base path under
 * storage/framework/testing/, never the repository's plugins/ or themes/.
 */
class ExtensionInstallVersionHistoryTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = base_path('storage/framework/testing/install-history-'.uniqid('', true));
        File::ensureDirectoryExists($this->root.'/plugins');
        File::ensureDirectoryExists($this->root.'/themes');
        File::ensureDirectoryExists($this->root.'/public');

        // The Tailwind source aggregator writes a tracked CSS file.
        $aggregator = Mockery::mock(PluginSourceAggregator::class);
        $aggregator->shouldReceive('regenerate')->andReturn([]);
        $this->app->instance(PluginSourceAggregator::class, $aggregator);

        // The install path scans the new code for the audit row's health;
        // the scan itself is not under test.
        $rescan = Mockery::mock(ExtensionRescanService::class);
        $rescan->shouldReceive('rescanPlugin')->andReturn([]);
        $rescan->shouldReceive('rescanTheme')->andReturn([]);
        $this->app->instance(ExtensionRescanService::class, $rescan);

        app(SecuritySettingRepository::class)->set('extension_security_preset', 'development');

        $langPath = $this->app->langPath();
        $this->app->setBasePath($this->root);
        $this->app->useLangPath($langPath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_cli_plugin_install_writes_one_install_row(): void
    {
        $this->placeOnDisk('plugins/HistoryDemo/plugin.json', 'HistoryDemo', 'history-demo');

        $this->artisan('dls:plugin:install', ['pluginName' => 'HistoryDemo', '--skip-build' => true])
            ->assertExitCode(0);

        $row = PluginVersionHistory::sole();
        $this->assertSame('history-demo', $row->plugin_slug);
        $this->assertSame(PluginVersionHistory::METHOD_INSTALL, $row->installation_method);
        $this->assertNull($row->old_version);
        $this->assertSame('1.2.3', $row->new_version);
        $this->assertNull($row->applied_by_id);
    }

    public function test_an_install_run_by_the_admin_panel_writes_one_row_with_the_member(): void
    {
        // The admin panel runs the same command with --applied-by; the
        // controller no longer writes a row of its own.
        $member = Member::factory()->create(['role' => MemberRole::SUPER_ADMIN]);
        $this->placeOnDisk('plugins/HistoryDemo/plugin.json', 'HistoryDemo', 'history-demo');

        $this->artisan('dls:plugin:install', [
            'pluginName' => 'HistoryDemo',
            '--skip-build' => true,
            '--applied-by' => (string) $member->id,
        ])->assertExitCode(0);

        $this->assertSame($member->id, PluginVersionHistory::sole()->applied_by_id);
    }

    public function test_a_cli_theme_install_writes_one_install_row(): void
    {
        $this->placeOnDisk('themes/HistoryTheme/theme.json', 'HistoryTheme', 'history-theme');

        $this->artisan('dls:theme:install', ['themeName' => 'HistoryTheme', '--skip-build' => true])
            ->assertExitCode(0);

        $row = ThemeVersionHistory::sole();
        $this->assertSame('history-theme', $row->theme_slug);
        $this->assertSame(ThemeVersionHistory::METHOD_INSTALL, $row->installation_method);
        $this->assertNull($row->old_version);
        $this->assertSame('1.2.3', $row->new_version);
    }

    public function test_the_theme_the_installation_wizard_seeds_writes_one_install_row(): void
    {
        $this->placeOnDisk('themes/DixlaseOnePage/theme.json', 'DixlaseOnePage', 'dixlase-onepage');

        $this->seed(ThemesTableSeeder::class);

        $row = ThemeVersionHistory::sole();
        $this->assertSame('dixlase-onepage', $row->theme_slug);
        $this->assertSame(ThemeVersionHistory::METHOD_INSTALL, $row->installation_method);
        $this->assertSame('1.2.3', $row->new_version);
        $this->assertNull($row->applied_by_id);
    }

    private function placeOnDisk(string $manifest, string $name, string $slug): void
    {
        File::ensureDirectoryExists(dirname($this->root.'/'.$manifest));
        File::put($this->root.'/'.$manifest, (string) json_encode([
            'name' => $name,
            'slug' => $slug,
            'version' => '1.2.3',
            'license' => 'MIT',
        ]));
    }
}
