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

use App\Console\Traits\RecordsExtensionOperation;
use App\Models\Theme;
use App\Services\Extension\ExtensionSourceSidecar;
use App\Services\ExtensionOperationService;
use App\Services\ThemeMigrator;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Filesystem\Filesystem;

class ThemeUninstall extends Command
{
    use RecordsExtensionOperation;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dls:theme:uninstall 
                            {themeName : The name of the theme to uninstall}
                            {--rollback : Rollback database migrations}
                            {--force : Force uninstall even if theme is enabled}
                            {--applied-by= : Member id recorded as the actor (the admin screen passes it; CLI runs record none)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Uninstall a theme (its files are preserved)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(ExtensionSourceSidecar $sidecar)
    {
        $themeName = $this->argument('themeName');

        // Find the theme
        $theme = Theme::where('name', $themeName)
            ->orWhere('slug', $themeName)
            ->first();

        if (! $theme) {
            $this->error(__('admin/command/theme-uninstall.theme_not_found', ['themeName' => $themeName]));

            return Command::FAILURE;
        }

        // The default theme is never uninstalled, with or without --force,
        // the same rule the admin screen applies (#1588).
        if ($theme->isDefaultTheme()) {
            $this->error(__('http/controllers/admin/settings/admin_themes_settings_controller.default_theme_cannot_uninstall'));

            return Command::FAILURE;
        }

        // Check if theme is enabled (unless --force is specified)
        if ($theme->isEnabledOnAnySite() && ! $this->option('force')) {
            $this->error(__('admin/command/theme-uninstall.cannot_uninstall_enabled', ['themeName' => $theme->name]));
            $this->warn(__('admin/command/theme-uninstall.disable_first'));

            return Command::FAILURE;
        }

        // Ask for confirmation (unless --no-interaction is specified)
        if (! $this->option('no-interaction')) {
            if (! $this->confirm(__('admin/command/theme-uninstall.confirmation', ['themeName' => $theme->name]))) {
                $this->info(__('admin/command/theme-uninstall.cancelled'));

                return Command::SUCCESS;
            }
        }

        // Roll back migrations. A rollback that was asked for and failed
        // stops the uninstall: the theme stays installed with its tables, and
        // the command reports a failure, as dls:plugin:uninstall does when its
        // rollback throws. Going on would remove the row and report success
        // while the tables are still there (#1587).
        $rollback = $this->option('rollback')
            || (! $this->option('no-interaction') && $this->confirm(__('admin/command/theme-uninstall.rollback_confirm', ['themeName' => $theme->name]), false));

        if ($rollback) {
            $this->info(__('admin/command/theme-uninstall.rollback_running'));
            try {
                $migrator = app()->make(ThemeMigrator::class, [
                    'files' => app(Filesystem::class),
                    'resolver' => app(ConnectionResolverInterface::class),
                    'migrationTable' => 'theme_migrations',
                    'themeSlug' => $theme->slug,
                ]);

                if ($migrator->hasMigrations($theme->directory)) {
                    // Set step to a large value to roll back all migrations
                    $migrator->rollback($theme->directory, ['step' => 999]);
                    $this->info(__('admin/command/theme-uninstall.rollback_done'));
                } else {
                    // A theme without migrations created no tables.
                    $this->info(__('admin/command/theme-uninstall.rollback_nothing'));
                }
            } catch (\Throwable $e) {
                $this->error(__('admin/command/theme-uninstall.rollback_failed', [
                    'themeName' => $theme->name,
                    'error' => $e->getMessage(),
                ]));

                return Command::FAILURE;
            }
        } else {
            $this->info(__('admin/command/theme-uninstall.rollback_skipped'));
        }

        // Note: .git/info/exclude and composer.local.json are updated in ThemeDelete,
        // not here because uninstall does not delete files

        // Delete theme from database
        $theme->delete();

        // The row held the source linkage while the theme was installed.
        // Hand it back to the files that stay on disk, as a download leaves
        // it, so a stale copy is still flagged and a reinstall keeps its
        // update source (#485).
        $manifestPath = $theme->manifestPath();
        if ($manifestPath !== null) {
            $sidecar->restoreFromRow(dirname($manifestPath), $theme);
        }

        $this->recordExtensionOperation(ExtensionOperationService::TYPE_THEME, ExtensionOperationService::OPERATION_UNINSTALLED, $theme, [
            'name' => $theme->name,
            'slug' => $theme->slug,
            'version' => $theme->version,
        ]);

        $this->info(__('admin/command/theme-uninstall.uninstalled', ['themeName' => $theme->name]));
        $this->info(__('admin/command/theme-uninstall.files_preserved'));
        $this->info(__('admin/command/theme-uninstall.delete_hint'));

        return Command::SUCCESS;
    }
}
