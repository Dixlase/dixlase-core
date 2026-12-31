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

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\Plugin;
use App\Models\Theme;
use App\Services\Theme\EnabledThemeLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * make:link-assets links only the extensions' assets (issue #1493).
 *
 * The plugin and theme symlink commands are replaced by stubs, so no test
 * touches the checkout's public/assets/, and the public path points at a
 * throwaway directory for the admin-link cases.
 */
class MakeLinkAssetsTest extends TestCase
{
    use RefreshDatabase;

    private ?string $publicRoot = null;

    private string $originalPublicPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalPublicPath = public_path();
        $this->publicRoot = storage_path('framework/testing/link-assets-'.uniqid('', true));
        File::ensureDirectoryExists($this->publicRoot.'/assets');
        $this->app->usePublicPath($this->publicRoot);
    }

    protected function tearDown(): void
    {
        $this->app->usePublicPath($this->originalPublicPath);

        if ($this->publicRoot !== null) {
            $admin = $this->publicRoot.'/assets/admin';
            if (is_link($admin)) {
                @unlink($admin);
            }
            File::deleteDirectory($this->publicRoot);
        }

        parent::tearDown();
    }

    public function test_it_removes_the_old_admin_link_and_creates_none(): void
    {
        $target = $this->publicRoot.'/views-admin';
        File::ensureDirectoryExists($target);
        symlink($target, $this->publicRoot.'/assets/admin');

        $this->stubSymlinkCommands(pluginExit: 0, themeExit: 0);
        $this->enableTheme();

        $this->artisan('make:link-assets')->assertExitCode(0);

        $this->assertFalse(is_link($this->publicRoot.'/assets/admin'));
        $this->assertFileDoesNotExist($this->publicRoot.'/assets/admin');
        $this->assertDirectoryExists($target, 'only the link goes, never its target');
    }

    public function test_it_leaves_a_real_directory_at_the_admin_path(): void
    {
        File::ensureDirectoryExists($this->publicRoot.'/assets/admin');

        $this->stubSymlinkCommands(pluginExit: 0, themeExit: 0);
        $this->enableTheme();

        $this->artisan('make:link-assets')->assertExitCode(0);

        $this->assertDirectoryExists($this->publicRoot.'/assets/admin');
    }

    public function test_a_failed_plugin_link_makes_the_command_fail(): void
    {
        Plugin::create([
            'name' => 'Acme',
            'directory' => 'Acme',
            'slug' => 'acme',
            'namespace' => 'Plugins\\Acme',
            'version' => '1.0.0',
            'enabled_at' => now(),
        ]);

        $this->stubSymlinkCommands(pluginExit: 1, themeExit: 0);
        $this->enableTheme();

        $this->artisan('make:link-assets')
            ->expectsOutputToContain('Failed to create link for plugin Acme')
            ->assertExitCode(1);
    }

    public function test_a_failed_theme_link_makes_the_command_fail(): void
    {
        $this->stubSymlinkCommands(pluginExit: 0, themeExit: 1);
        $this->enableTheme();

        $this->artisan('make:link-assets')
            ->expectsOutputToContain('Failed to create link for theme Acme Theme')
            ->assertExitCode(1);
    }

    private function stubSymlinkCommands(int $pluginExit, int $themeExit): void
    {
        Artisan::command('dls:plugin:symlink {action} {plugin?} {--all}', fn () => $pluginExit);
        Artisan::command('dls:theme:symlink {action} {theme?} {--all}', fn () => $themeExit);
    }

    private function enableTheme(): void
    {
        $theme = Theme::create([
            'name' => 'Acme Theme',
            'directory' => 'AcmeTheme',
            'slug' => 'acme-theme',
        ]);

        $lookup = $this->createStub(EnabledThemeLookup::class);
        $lookup->method('idsOnAnySite')->willReturn([$theme->id]);
        $this->app->instance(EnabledThemeLookup::class, $lookup);
    }
}
