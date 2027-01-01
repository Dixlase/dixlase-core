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

namespace App\Services\Plugin;

use Illuminate\Support\Facades\File;

/**
 * What a plugin's composer.json may require (dixlase-core#615)
 *
 * Core never installs a plugin's dependencies: the generated
 * composer.local.json carries only each extension's autoload map, so
 * Composer never sees a plugin's `require`. A package listed there is
 * therefore never installed, and the plugin only works where core happens
 * to ship the same package at a compatible version.
 *
 * The rule is that a plugin may require only the platform (`php` and
 * `ext-*`) and Dixlase packages (`dixlase/*`). Anything else is reported as
 * a warning, not refused: a library core already ships may well work, but
 * nothing guarantees it keeps working after a core update.
 */
final class ComposerRequirePolicy
{
    /**
     * Whether a plugin may list this package under `require`
     */
    public static function isAllowed(string $package): bool
    {
        $package = strtolower(trim($package));

        return $package === 'php'
            || str_starts_with($package, 'ext-')
            || str_starts_with($package, 'dixlase/');
    }

    /**
     * The `require` entries a decoded composer.json lists that are not allowed
     *
     * @param  array<mixed>  $composer
     * @return list<string> package names, in the order they are declared
     */
    public static function disallowed(array $composer): array
    {
        $require = $composer['require'] ?? null;

        if (! is_array($require)) {
            return [];
        }

        $names = [];

        foreach (array_keys($require) as $package) {
            if (is_string($package) && $package !== '' && ! self::isAllowed($package)) {
                $names[] = $package;
            }
        }

        return $names;
    }

    /**
     * The disallowed `require` entries of the composer.json in a plugin directory
     *
     * A missing or unreadable composer.json yields nothing: this check is
     * about what the file asks for, and other checks report a broken one.
     *
     * @return list<string>
     */
    public static function disallowedInDirectory(string $pluginPath): array
    {
        $composerPath = rtrim($pluginPath, '/').'/composer.json';

        if (! File::exists($composerPath)) {
            return [];
        }

        try {
            $data = json_decode(File::get($composerPath), true);
        } catch (\Throwable) {
            return [];
        }

        return is_array($data) ? self::disallowed($data) : [];
    }
}
