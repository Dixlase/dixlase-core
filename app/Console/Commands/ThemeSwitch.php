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

use App\Console\Traits\AnnouncesRenamedName;
use App\Console\Traits\GuardsExtensionActivation;
use App\Console\Traits\RecordsExtensionOperation;
use App\Contracts\Site\SiteContextInterface;
use App\Models\Theme;
use App\Services\ExtensionOperationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ThemeSwitch extends Command
{
    use AnnouncesRenamedName;
    use GuardsExtensionActivation;
    use RecordsExtensionOperation;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dls:theme:switch {themeName? : The name or slug of the theme to switch to (omit to choose interactively)} {--force : Switch even when the health check asks for confirmation (warning or acknowledgement); a blocked theme is still refused} {--applied-by= : Member id recorded as the actor (the admin screen passes it; CLI runs record none)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Switch the active theme';

    /** A second name for this command, kept until GA (#1404) */
    protected $aliases = ['dls:theme:enable'];

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $themeName = $this->argument('themeName');

        // If no theme name provided, show interactive choice
        if (! $themeName) {
            return $this->interactiveSwitch();
        }

        // Find the theme
        $theme = Theme::where('name', $themeName)
            ->orWhere('slug', $themeName)
            ->first();

        if (! $theme) {
            $this->error(__('admin/command/theme-switch.theme_not_found', ['themeName' => $themeName]));

            return Command::FAILURE;
        }

        // Check if theme is installed
        if (! $theme->isInstalled()) {
            $this->error(__('admin/command/theme-switch.not_installed', ['themeName' => $theme->name]));
            $this->info(__('admin/command/theme-switch.install_first', ['themeName' => $theme->name]));

            return Command::FAILURE;
        }

        return $this->switchTheme($theme);
    }

    /**
     * Switch to the specified theme
     *
     * @return int
     */
    protected function switchTheme(Theme $theme)
    {
        // Get the current site's enabled theme ID from theme_settings
        $siteId = $this->currentSiteId();
        $currentThemeId = $this->enabledThemeId($siteId);

        // Check if already enabled
        if ($currentThemeId && $currentThemeId == $theme->id) {
            $this->info(__('admin/command/theme-switch.already_enabled', ['themeName' => $theme->name]));

            return Command::SUCCESS;
        }

        // Same health / signature check the admin panel runs before it
        // switches the theme, so the security preset means the same thing
        // on the command line (dixlase-core#492).
        if (! $this->passesActivationGate('theme', (string) $theme->slug, (string) $theme->name, 'switched', (bool) $this->option('force'))) {
            return Command::FAILURE;
        }

        // Get current theme for display message
        if ($currentThemeId) {
            $currentTheme = Theme::find($currentThemeId);
            if ($currentTheme) {
                $this->info(__('admin/command/theme-switch.disabled', ['themeName' => $currentTheme->name]));
            }
        }

        // Update or create the current site's enabled_theme_id setting.
        // theme_settings is unique on (site_id, key) and site_id has no
        // default, so the match has to carry the site (dixlase-core#1227).
        DB::table('theme_settings')
            ->updateOrInsert(
                ['site_id' => $siteId, 'key' => 'enabled_theme_id'],
                // created_at only on insert: the query builder writes no timestamps itself.
                fn (bool $exists) => ($exists ? [] : ['created_at' => now()])
                    + ['value' => $theme->id, 'updated_at' => now()]
            );

        // Recorded as theme_enabled, as the admin panel always has.
        $this->recordExtensionOperation(ExtensionOperationService::TYPE_THEME, ExtensionOperationService::OPERATION_ENABLED, $theme, [
            'name' => $theme->name,
            'slug' => $theme->slug,
            'version' => $theme->version,
            'health_status' => $this->extensionHealthStatus(ExtensionOperationService::TYPE_THEME, (string) $theme->slug),
        ]);

        $this->info(__('admin/command/theme-switch.switched', ['themeName' => $theme->name]));

        // Update symlink
        try {
            \Artisan::call('dls:theme:symlink', [
                'action' => 'create',
                'theme' => $theme->directory,
            ]);
        } catch (\Exception $e) {
            $this->warn(__('admin/command/theme-switch.symlink_warning'));
        }

        return Command::SUCCESS;
    }

    /**
     * Interactive theme selection
     *
     * @return int
     */
    protected function interactiveSwitch()
    {
        $themes = Theme::whereNotNull('installed_at')->get();

        if ($themes->isEmpty()) {
            $this->error(__('admin/command/theme-switch.no_installed_themes'));

            return Command::FAILURE;
        }

        // Get the current site's enabled theme ID from theme_settings
        $currentThemeId = $this->enabledThemeId($this->currentSiteId());
        $currentTheme = $currentThemeId ? Theme::find($currentThemeId) : null;

        // Create choices array
        $choices = $themes->mapWithKeys(function ($theme) use ($currentThemeId) {
            $label = $theme->name;
            if ($currentThemeId && $currentThemeId == $theme->id) {
                $label .= ' '.__('admin/command/theme-switch.current_marker');
            }

            return [$theme->slug => $label];
        })->toArray();

        $selected = $this->choice(
            __('admin/command/theme-switch.select_prompt'),
            $choices,
            $currentTheme ? $currentTheme->slug : null
        );

        // Find selected theme by the choice value (which is the label)
        $selectedSlug = array_search($selected, $choices);
        $theme = $themes->firstWhere('slug', $selectedSlug);

        if (! $theme) {
            $this->error(__('admin/command/theme-switch.selection_error'));

            return Command::FAILURE;
        }

        return $this->switchTheme($theme);
    }

    /**
     * The site whose theme this run switches: the one SiteContext resolves
     * (the primary site on the command line).
     */
    protected function currentSiteId(): int
    {
        return app(SiteContextInterface::class)->currentSiteId();
    }

    /**
     * The enabled_theme_id stored for the given site, or null when the site
     * has no row yet.
     */
    protected function enabledThemeId(int $siteId): mixed
    {
        return DB::table('theme_settings')
            ->where('site_id', $siteId)
            ->where('key', 'enabled_theme_id')
            ->value('value');
    }
}
