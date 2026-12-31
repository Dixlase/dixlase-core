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

namespace App\Support\Install;

/**
 * Records, outside `.env`, that this site has been installed.
 *
 * `INSTALLED=true` lives in `.env`, so a site that loses its `.env` loses
 * the only record that it was ever installed. CheckInstallationReady can
 * still recognise it when the database answers with the recreated
 * settings, but on MySQL / MariaDB the `.env.example` defaults do not
 * reach the database, and the site would open the install wizard again.
 * This file is the record that survives: when it exists and `.env` does
 * not, the request stops with a 503 that asks for `.env` to be restored.
 *
 * It is written when the installation is finalised, and by the first
 * request that sees an installed site without it (so sites installed
 * before this class existed get one too). It holds only the time it was
 * written. To reinstall a site from scratch, delete it along with `.env`.
 */
class InstalledMarker
{
    /**
     * Record that the site is installed. Does nothing when already recorded.
     */
    public static function mark(): void
    {
        $path = self::path();

        if (is_file($path)) {
            return;
        }

        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        @file_put_contents($path, (string) time(), LOCK_EX);
    }

    /**
     * Has this site been recorded as installed?
     */
    public static function exists(): bool
    {
        return is_file(self::path());
    }

    /**
     * Where the marker lives.
     *
     * `app.installed_marker` in config/app.php, relative to `storage/`
     * unless absolute. `storage/framework/` is writable on every supported
     * install and is not part of a deploy, so a copy of the code taken to
     * another host does not carry the marker with it.
     */
    public static function path(): string
    {
        $path = (string) config('app.installed_marker', 'framework/installed');

        return str_starts_with($path, DIRECTORY_SEPARATOR) ? $path : storage_path($path);
    }
}
