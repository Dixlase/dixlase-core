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

namespace Tests\Feature\Theme;

use App\Contracts\Repositories\ThemeRepositoryInterface;
use App\Contracts\Site\SiteContextInterface;
use App\Helpers\ThemeHelper;
use App\Http\Controllers\Admin\Settings\AdminThemesSettingsController;
use App\Models\Site;
use App\Models\Theme;
use App\Services\Csp\CspExtensionLoader;
use App\Services\Site\SiteContext;
use App\Services\Theme\EnabledThemeLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Readers of enabled_theme_id follow the current site, and the guards on
 * removing a theme look at every site (dixlase-core#1253).
 *
 * Regression: each reader matched theme_settings by key alone and took the
 * first row, whichever site it belonged to.
 */
class EnabledThemeSiteScopeTest extends TestCase
{
    use RefreshDatabase;

    private Site $primarySite;

    private Site $otherSite;

    private Theme $primaryTheme;

    private Theme $otherTheme;

    private ?string $root = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->primarySite = Site::query()->where('is_primary', true)->firstOrFail();
        $this->otherSite = Site::create([
            'slug' => 'second',
            'name' => 'Second Site',
            'primary_locale' => 'en',
            'timezone' => 'UTC',
            'is_primary' => false,
            'is_active' => true,
        ]);

        $this->primaryTheme = $this->makeTheme('primary-theme');
        $this->otherTheme = $this->makeTheme('other-theme');

        DB::table('theme_settings')->where('key', 'enabled_theme_id')->delete();
        $this->enableOn($this->primarySite, $this->primaryTheme);
        $this->enableOn($this->otherSite, $this->otherTheme);
    }

    protected function tearDown(): void
    {
        if ($this->root !== null) {
            File::deleteDirectory($this->root);
        }

        parent::tearDown();
    }

    public function test_each_site_reads_its_own_theme(): void
    {
        $installed = $_SERVER['INSTALLED'] ?? null;
        $_SERVER['INSTALLED'] = 'true';

        try {
            foreach ([
                [$this->primarySite, $this->primaryTheme, $this->otherTheme],
                [$this->otherSite, $this->otherTheme, $this->primaryTheme],
            ] as [$site, $own, $foreign]) {
                app(SiteContextInterface::class)->setCurrent($site->id);

                $this->assertSame($own->id, app(ThemeRepositoryInterface::class)->getEnabledThemeId());
                $this->assertSame($own->directory, app(ThemeRepositoryInterface::class)->getEnabledThemeDirectory());
                $this->assertSame($own->directory, get_active_theme_directory());
                $this->assertSame($own->id, ThemeHelper::getActiveTheme()?->id);
                $this->assertTrue($own->isEnabled());
                $this->assertFalse($foreign->isEnabled());
            }
        } finally {
            if ($installed === null) {
                unset($_SERVER['INSTALLED']);
            } else {
                $_SERVER['INSTALLED'] = $installed;
            }
        }
    }

    public function test_csp_loads_the_current_sites_theme(): void
    {
        app(SiteContextInterface::class)->setCurrent($this->otherSite->id);

        $loader = Mockery::mock(CspExtensionLoader::class)->makePartial();
        $loader->shouldReceive('loadTheme')->once()
            ->withArgs(fn (string $slug): bool => $slug === 'other-theme')
            ->andReturn([]);

        $loader->loadThemes();
    }

    public function test_a_site_without_a_row_does_not_borrow_another_sites_theme(): void
    {
        DB::table('theme_settings')->where('site_id', $this->otherSite->id)->delete();
        app(SiteContextInterface::class)->setCurrent($this->otherSite->id);

        $this->assertNull(app(EnabledThemeLookup::class)->currentId());
    }

    public function test_the_lookup_falls_back_to_the_lowest_site_when_no_site_is_current(): void
    {
        Site::query()->update(['is_primary' => false]);

        $lookup = new EnabledThemeLookup(new SiteContext());

        $this->assertSame($this->primaryTheme->id, $lookup->currentId());
    }

    public function test_a_theme_used_by_another_site_cannot_be_uninstalled_from_the_admin_panel(): void
    {
        app(SiteContextInterface::class)->setCurrent($this->primarySite->id);
        Artisan::shouldReceive('call')->never();

        $response = app(AdminThemesSettingsController::class)
            ->uninstall($this->otherTheme->id, Request::create('/', 'POST'));

        $this->assertSame(
            __('http/controllers/admin/settings/admin_themes_settings_controller.active_theme_cannot_uninstall'),
            $response->getSession()->get('error')
        );
    }

    #[DataProvider('siteSlugs')]
    public function test_a_theme_used_by_any_site_cannot_be_uninstalled_or_deleted_from_the_cli(string $current): void
    {
        $this->useThrowawayBasePath();
        $site = $current === 'second' ? $this->otherSite : $this->primarySite;
        app(SiteContextInterface::class)->setCurrent($site->id);

        foreach ([$this->primaryTheme, $this->otherTheme] as $theme) {
            File::ensureDirectoryExists($this->root.'/themes/'.$theme->directory);

            $this->artisan('dls:theme:uninstall', ['themeName' => $theme->slug, '--no-interaction' => true])
                ->assertExitCode(1);
            $this->assertNotNull($theme->fresh()?->installed_at);

            // The delete command checks "installed" first; pass that gate.
            $theme->forceFill(['installed_at' => null])->save();
            $this->artisan('dls:theme:delete', ['themeDirectory' => $theme->directory, '--force' => true])
                ->assertExitCode(1);
            $this->assertDirectoryExists($this->root.'/themes/'.$theme->directory);
            $theme->forceFill(['installed_at' => now()])->save();
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function siteSlugs(): array
    {
        return ['on the primary site' => ['primary'], 'on the second site' => ['second']];
    }

    public function test_no_core_code_reads_the_row_outside_the_known_places(): void
    {
        $allowed = [
            'Services/Theme/EnabledThemeLookup.php',
            // Writes the row, scoped by its own change (dixlase-core#1227).
            'Console/Commands/ThemeSwitch.php',
            // Reads every site's row on purpose.
            'Console/Commands/ExtensionsRescan.php',
        ];

        $found = [];
        foreach (Finder::create()->files()->in(app_path())->name('*.php')->contains('/[\'"]enabled_theme_id[\'"]/') as $file) {
            $found[] = str_replace('\\', '/', $file->getRelativePathname());
        }

        $this->assertSame([], array_values(array_diff($found, $allowed)));
    }

    private function useThrowawayBasePath(): void
    {
        $this->root = base_path('storage/framework/testing/enabled-theme-site-'.uniqid('', true));
        File::ensureDirectoryExists($this->root.'/themes');

        $langPath = $this->app->langPath();
        $this->app->setBasePath($this->root);
        $this->app->useLangPath($langPath);
    }

    private function makeTheme(string $slug): Theme
    {
        $directory = str_replace('-', '', ucwords($slug, '-'));

        return Theme::forceCreate([
            'name' => $directory,
            'directory' => $directory,
            'slug' => $slug,
            'version' => '1.0.0',
            'installed_at' => now(),
        ]);
    }

    private function enableOn(Site $site, Theme $theme): void
    {
        DB::table('theme_settings')->insert([
            'site_id' => $site->id,
            'key' => 'enabled_theme_id',
            'value' => (string) $theme->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
