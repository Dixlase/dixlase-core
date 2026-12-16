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

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Contracts\Site\SiteContextInterface;
use App\Models\Site;
use App\Models\Theme;
use App\Repositories\SecuritySettingRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * dls:theme:switch reads and writes the current site's enabled_theme_id
 * (dixlase-core#1227).
 *
 * Regression: the command matched theme_settings by key alone. With the row
 * missing the insert carried no site_id and failed on the NOT NULL column;
 * with more than one site it read and updated whichever row matched first.
 *
 * The command runs against a throwaway base path under
 * storage/framework/testing/, never the repository's themes/.
 */
class ThemeSwitchSiteScopeTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    private Site $primarySite;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = base_path('storage/framework/testing/theme-switch-site-'.uniqid('', true));
        File::ensureDirectoryExists($this->root.'/themes');
        File::ensureDirectoryExists($this->root.'/public');

        // Point base_path() at the throwaway tree, keeping the real lang/.
        $langPath = $this->app->langPath();
        $this->app->setBasePath($this->root);
        $this->app->useLangPath($langPath);

        // The health gate is covered by ExtensionActivationGateCommandTest.
        app(SecuritySettingRepository::class)->set('extension_security_preset', 'development');

        // Primary site is auto-seeded by TestCase::ensurePrimarySiteSeeded()
        $this->primarySite = Site::query()->where('is_primary', true)->firstOrFail();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_switch_writes_the_row_for_the_current_site_when_it_is_missing(): void
    {
        $theme = $this->makeTheme('site-theme');
        DB::table('theme_settings')->where('key', 'enabled_theme_id')->delete();

        $this->artisan('dls:theme:switch', ['themeName' => 'site-theme'])
            ->assertExitCode(0);

        $rows = DB::table('theme_settings')->where('key', 'enabled_theme_id')->get();
        $this->assertCount(1, $rows);
        $this->assertSame($this->primarySite->id, (int) $rows[0]->site_id);
        $this->assertSame((string) $theme->id, (string) $rows[0]->value);
    }

    public function test_switch_on_one_site_leaves_the_other_sites_row_unchanged(): void
    {
        $first = $this->makeTheme('first-theme');
        $second = $this->makeTheme('second-theme');
        $otherSite = $this->makeSecondarySite();

        // Switch on the secondary site. A key-only match lands on the
        // primary site's row (the lowest site_id), which must stay as it is.
        DB::table('theme_settings')->where('key', 'enabled_theme_id')->delete();
        $this->insertEnabledTheme($this->primarySite->id, $first->id);
        $this->insertEnabledTheme($otherSite->id, $first->id);

        app(SiteContextInterface::class)->setCurrent($otherSite->id);

        $this->artisan('dls:theme:switch', ['themeName' => 'second-theme'])
            ->assertExitCode(0);

        $this->assertSame((string) $second->id, $this->enabledThemeId($otherSite->id));
        $this->assertSame((string) $first->id, $this->enabledThemeId($this->primarySite->id));
    }

    public function test_switch_reads_the_current_sites_theme_when_deciding_it_is_already_enabled(): void
    {
        $first = $this->makeTheme('first-theme');
        $second = $this->makeTheme('second-theme');
        $otherSite = $this->makeSecondarySite();

        // The primary site already runs the requested theme; the secondary
        // site, which is current, does not. A key-only read sees the primary
        // site's row and reports the theme as already enabled.
        DB::table('theme_settings')->where('key', 'enabled_theme_id')->delete();
        $this->insertEnabledTheme($this->primarySite->id, $second->id);
        $this->insertEnabledTheme($otherSite->id, $first->id);

        app(SiteContextInterface::class)->setCurrent($otherSite->id);

        $this->artisan('dls:theme:switch', ['themeName' => 'second-theme'])
            ->assertExitCode(0);

        $this->assertSame((string) $second->id, $this->enabledThemeId($otherSite->id));
    }

    private function makeTheme(string $slug): Theme
    {
        return Theme::forceCreate([
            'name' => str_replace('-', '', ucwords($slug, '-')),
            'directory' => str_replace('-', '', ucwords($slug, '-')),
            'slug' => $slug,
            'version' => '1.0.0',
            'installed_at' => now(),
        ]);
    }

    private function makeSecondarySite(): Site
    {
        return Site::create([
            'slug' => 'second',
            'name' => 'Second Site',
            'primary_locale' => 'en',
            'timezone' => 'UTC',
            'is_primary' => false,
            'is_active' => true,
        ]);
    }

    private function insertEnabledTheme(int $siteId, int $themeId): void
    {
        DB::table('theme_settings')->insert([
            'site_id' => $siteId,
            'key' => 'enabled_theme_id',
            'value' => (string) $themeId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function enabledThemeId(int $siteId): ?string
    {
        $value = DB::table('theme_settings')
            ->where('site_id', $siteId)
            ->where('key', 'enabled_theme_id')
            ->value('value');

        return $value === null ? null : (string) $value;
    }
}
