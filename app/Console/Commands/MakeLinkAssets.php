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

use App\Models\Plugin;
use App\Models\Theme;
use App\Services\Theme\EnabledThemeLookup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class MakeLinkAssets extends Command
{
    protected $signature = 'make:link-assets';

    protected $description = 'Create the asset links of the enabled plugins and themes';

    public function handle(): int
    {
        $failed = false;

        // Earlier versions linked public/assets/admin to the admin view
        // templates. Nothing reads that path, and templates have no reason
        // to sit under the web root, so a link left by such a run is removed
        // (issue #1493).
        $this->removeLegacyAdminLink(public_path('assets/admin'));

        // Assets of enabled plugins
        $enabledPlugins = Plugin::whereNotNull('enabled_at')->get();
        foreach ($enabledPlugins as $plugin) {
            $failed = ! $this->linkExtension('dls:plugin:symlink', 'plugin', $plugin->directory, $plugin->name) || $failed;
        }

        // Assets of the themes enabled on any site
        $themes = Theme::whereIn('id', app(EnabledThemeLookup::class)->idsOnAnySite())->get();
        foreach ($themes as $theme) {
            $failed = ! $this->linkExtension('dls:theme:symlink', 'theme', $theme->directory, $theme->name) || $failed;
        }

        if ($themes->isEmpty()) {
            $this->error('Enabled theme not found.');
            $failed = true;
        }

        if ($failed) {
            $this->error('Some asset links could not be created.');

            return self::FAILURE;
        }

        $this->info('All asset symbolic links have been created.');

        return self::SUCCESS;
    }

    /**
     * Run one symlink command and report its result.
     */
    private function linkExtension(string $command, string $argument, string $directory, string $name): bool
    {
        try {
            $exitCode = Artisan::call($command, [
                'action' => 'create',
                $argument => $directory,
            ]);
        } catch (\Throwable $e) {
            $this->error("Failed to create link for {$argument} {$name}: {$e->getMessage()}");

            return false;
        }

        if ($exitCode !== self::SUCCESS) {
            $this->error("Failed to create link for {$argument} {$name}: ".trim(Artisan::output()));

            return false;
        }

        $this->info("Link created for {$argument}: {$name}");

        return true;
    }

    /**
     * Remove the public/assets/admin link an earlier version created.
     *
     * Only a symbolic link is removed; a real directory at that path is
     * left alone, since it is not something this command made.
     */
    private function removeLegacyAdminLink(string $link): void
    {
        if (! is_link($link)) {
            return;
        }

        if (@unlink($link) || (is_dir($link) && @rmdir($link))) {
            $this->info("Removed the old admin link: {$link}");
        } else {
            $this->warn("Could not remove the old admin link: {$link}");
        }
    }
}
