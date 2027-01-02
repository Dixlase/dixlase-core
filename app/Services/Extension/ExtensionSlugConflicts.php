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

namespace App\Services\Extension;

use App\Models\Plugin;
use App\Models\Theme;
use App\Support\ExtensionDirectories;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Directories that declare a slug another directory already claims.
 *
 * Audit results, signature status and health scores are stored and read by
 * slug, and the slug comes from the manifest the directory supplies. A second
 * directory declaring an installed extension's slug would therefore be shown
 * with that extension's results, not its own (dixlase-core#1576).
 *
 * For every slug claimed by more than one directory, the installed directory
 * owns it and every other directory is a conflict. When none of them is
 * installed, all of them are conflicts: nothing says which one the stored
 * results describe.
 *
 * The slug is read the way the admin screens read it: the manifest's `slug`,
 * or the same fallback derived from the directory name.
 */
class ExtensionSlugConflicts
{
    /**
     * @return array<string, array{slug: string, owner: string|null}> conflicting directory => its slug and the owning directory
     */
    public function forPlugins(): array
    {
        return $this->find(
            ExtensionDirectories::pluginsRoot(),
            'plugin.json',
            static fn (string $dir): string => Str::slug(Str::headline($dir), '-'),
            $this->installedDirectoriesBySlug(Plugin::class),
        );
    }

    /**
     * @return array<string, array{slug: string, owner: string|null}> conflicting directory => its slug and the owning directory
     */
    public function forThemes(): array
    {
        return $this->find(
            ExtensionDirectories::themesRoot(),
            'theme.json',
            static fn (string $dir): string => Str::slug($dir),
            $this->installedDirectoriesBySlug(Theme::class),
        );
    }

    /**
     * @param  callable(string): string  $fallbackSlug
     * @param  array<string, string>  $installed  slug => installed directory
     * @return array<string, array{slug: string, owner: string|null}>
     */
    protected function find(string $root, string $manifest, callable $fallbackSlug, array $installed): array
    {
        if (! File::isDirectory($root)) {
            return [];
        }

        $bySlug = [];
        foreach (File::directories($root) as $path) {
            $dir = basename($path);
            if (! ExtensionDirectories::isInstalledName($dir)) {
                continue;
            }

            $bySlug[$this->slugOf($path, $manifest) ?? $fallbackSlug($dir)][] = $dir;
        }

        $conflicts = [];
        foreach ($bySlug as $slug => $dirs) {
            if (count($dirs) < 2) {
                continue;
            }

            $slug = (string) $slug;
            $owner = null;
            if (isset($installed[$slug])) {
                // Directory names are matched without regard to case, the way
                // ResolvesExtensionDirectory matches them.
                foreach ($dirs as $dir) {
                    if (strcasecmp($dir, $installed[$slug]) === 0) {
                        $owner = $dir;
                        break;
                    }
                }
            }

            foreach ($dirs as $dir) {
                if ($dir !== $owner) {
                    $conflicts[$dir] = ['slug' => $slug, 'owner' => $owner];
                }
            }
        }

        ksort($conflicts);

        return $conflicts;
    }

    protected function slugOf(string $path, string $manifest): ?string
    {
        $file = $path.DIRECTORY_SEPARATOR.$manifest;
        if (! File::isFile($file)) {
            return null;
        }

        $data = json_decode((string) File::get($file), true);

        return is_array($data) && isset($data['slug']) && is_string($data['slug']) && $data['slug'] !== ''
            ? $data['slug']
            : null;
    }

    /**
     * @param  class-string<Plugin>|class-string<Theme>  $model
     * @return array<string, string>
     */
    protected function installedDirectoriesBySlug(string $model): array
    {
        try {
            return $model::query()->pluck('directory', 'slug')
                ->filter(static fn ($dir): bool => is_string($dir) && $dir !== '')
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }
}
