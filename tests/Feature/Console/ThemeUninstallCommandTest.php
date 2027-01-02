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

use App\Models\Theme;
use App\Services\ThemeMigrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Mockery;
use Tests\TestCase;

/**
 * dls:theme:uninstall and dls:theme:delete refuse the default theme, as the
 * admin screen does (dixlase-core#1588), and dls:theme:uninstall stops with a
 * failure when the table rollback it was asked for fails (dixlase-core#1587).
 */
class ThemeUninstallCommandTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $createdPaths = [];

    protected function tearDown(): void
    {
        foreach (array_reverse($this->createdPaths) as $path) {
            // Plain PHP: the File facade may be a mock here.
            foreach (glob($path.'/*') ?: [] as $file) {
                is_dir($file) ? @rmdir($file) : @unlink($file);
            }
            @rmdir($path);
        }

        parent::tearDown();
    }

    public function test_uninstall_refuses_the_default_theme_even_with_force(): void
    {
        $theme = $this->makeTheme(config('themes.default_theme_slug', 'dixlase-onepage'), 'DefaultThemeProbe');
        $this->useMigrator($this->migratorThatMustNotRun());

        $this->artisan('dls:theme:uninstall', [
            'themeName' => $theme->slug,
            '--force' => true,
            '--rollback' => true,
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain(__('http/controllers/admin/settings/admin_themes_settings_controller.default_theme_cannot_uninstall'))
            ->assertFailed();

        $this->assertDatabaseHas('themes', ['id' => $theme->id]);
    }

    public function test_uninstall_stops_when_the_requested_rollback_fails(): void
    {
        $theme = $this->makeTheme('rollback-theme', 'RollbackTheme');

        $migrator = Mockery::mock(ThemeMigrator::class);
        $migrator->shouldReceive('hasMigrations')->with('RollbackTheme')->andReturn(true);
        $migrator->shouldReceive('rollback')->once()->andThrow(new \RuntimeException('table is locked'));
        $this->useMigrator($migrator);

        $this->artisan('dls:theme:uninstall', [
            'themeName' => $theme->slug,
            '--rollback' => true,
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('table is locked')
            ->doesntExpectOutputToContain(__('admin/command/theme-uninstall.uninstalled', ['themeName' => $theme->name]))
            ->assertFailed();

        // The theme stays installed, so the operator can retry.
        $this->assertDatabaseHas('themes', ['id' => $theme->id]);
    }

    public function test_uninstall_with_rollback_succeeds_for_a_theme_without_migrations(): void
    {
        $theme = $this->makeTheme('plain-theme', 'PlainTheme');

        $migrator = Mockery::mock(ThemeMigrator::class);
        $migrator->shouldReceive('hasMigrations')->with('PlainTheme')->andReturn(false);
        $migrator->shouldReceive('rollback')->never();
        $this->useMigrator($migrator);

        $this->artisan('dls:theme:uninstall', [
            'themeName' => $theme->slug,
            '--rollback' => true,
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain(__('admin/command/theme-uninstall.rollback_nothing'))
            ->assertSuccessful();

        $this->assertDatabaseMissing('themes', ['id' => $theme->id]);
    }

    public function test_uninstall_with_rollback_removes_the_theme_when_the_rollback_succeeds(): void
    {
        $theme = $this->makeTheme('tables-theme', 'TablesTheme');

        $migrator = Mockery::mock(ThemeMigrator::class);
        $migrator->shouldReceive('hasMigrations')->andReturn(true);
        $migrator->shouldReceive('rollback')->once()->with('TablesTheme', ['step' => 999])->andReturn([]);
        $this->useMigrator($migrator);

        $this->artisan('dls:theme:uninstall', [
            'themeName' => $theme->slug,
            '--rollback' => true,
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain(__('admin/command/theme-uninstall.rollback_done'))
            ->assertSuccessful();

        $this->assertDatabaseMissing('themes', ['id' => $theme->id]);
    }

    public function test_delete_refuses_the_default_theme_by_its_row(): void
    {
        $theme = $this->makeTheme(config('themes.default_theme_slug', 'dixlase-onepage'), 'DefaultThemeRowProbe');
        $theme->forceFill(['installed_at' => null])->save();
        $this->makeThemeDirectory('DefaultThemeRowProbe', 'some-other-slug');

        File::partialMock()->shouldReceive('deleteDirectory')->never();

        $this->artisan('dls:theme:delete', ['themeDirectory' => 'DefaultThemeRowProbe', '--force' => true])
            ->expectsOutputToContain(__('http/controllers/admin/settings/admin_themes_settings_controller.default_theme_cannot_uninstall'))
            ->assertFailed();

        $this->assertDatabaseHas('themes', ['id' => $theme->id]);
    }

    public function test_delete_refuses_an_uninstalled_copy_of_the_default_theme(): void
    {
        // No row: the slug comes from theme.json.
        $this->makeThemeDirectory('DefaultThemeFilesProbe', config('themes.default_theme_slug', 'dixlase-onepage'));

        File::partialMock()->shouldReceive('deleteDirectory')->never();

        $this->artisan('dls:theme:delete', ['themeDirectory' => 'DefaultThemeFilesProbe', '--force' => true])
            ->expectsOutputToContain(__('http/controllers/admin/settings/admin_themes_settings_controller.default_theme_cannot_uninstall'))
            ->assertFailed();

        $this->assertDirectoryExists(base_path('themes/DefaultThemeFilesProbe'));
    }

    public function test_default_theme_directory_check_ignores_paths(): void
    {
        $this->assertFalse(Theme::isDefaultThemeDirectory('../themes/DixlaseOnePage'));
        $this->assertFalse(Theme::isDefaultThemeDirectory('a/b'));
        $this->assertFalse(Theme::isDefaultThemeDirectory(''));
        $this->assertFalse(Theme::isDefaultThemeDirectory(null));
        $this->assertTrue(Theme::isDefaultThemeSlug(config('themes.default_theme_slug', 'dixlase-onepage')));
        $this->assertFalse(Theme::isDefaultThemeSlug(''));
        $this->assertFalse(Theme::isDefaultThemeSlug(null));
    }

    private function makeTheme(string $slug, string $directory): Theme
    {
        return Theme::create([
            'name' => 'Theme '.$slug,
            'directory' => $directory,
            'slug' => $slug,
            'installed_at' => now(),
        ]);
    }

    /**
     * A throwaway theme directory under themes/, removed in tearDown(). The
     * themes/ directory itself is removed too when this test created it.
     */
    private function makeThemeDirectory(string $directory, string $slug): void
    {
        $root = base_path('themes');
        if (! is_dir($root)) {
            mkdir($root, 0755, true);
            $this->createdPaths[] = $root;
        }

        $path = $root.'/'.$directory;
        $this->assertDirectoryDoesNotExist($path, 'probe directory already exists');
        mkdir($path, 0755, true);
        $this->createdPaths[] = $path;
        file_put_contents($path.'/theme.json', json_encode(['name' => $directory, 'slug' => $slug]));
    }

    /**
     * The command resolves the migrator with constructor arguments, which
     * bypasses an instance binding, so bind a closure.
     */
    private function useMigrator(ThemeMigrator $migrator): void
    {
        $this->app->bind(ThemeMigrator::class, fn () => $migrator);
    }

    private function migratorThatMustNotRun(): ThemeMigrator
    {
        $migrator = Mockery::mock(ThemeMigrator::class);
        $migrator->shouldReceive('hasMigrations')->never();
        $migrator->shouldReceive('rollback')->never();

        return $migrator;
    }
}
