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

namespace App\Console\Commands;

/**
 * Download a theme from an extension source (#1428): the theme
 * counterpart of dls:plugin:download. --extract places it under themes/,
 * withholds its autoload files until dls:theme:install and records the
 * source next to theme.json. An existing theme directory is never
 * replaced; an installed theme changes through dls:theme:update.
 */
class ThemeDownload extends PluginDownload
{
    protected $signature = 'dls:theme:download
        {slug : Theme slug to download}
        {--to= : Specific version to download (defaults to latest)}
        {--source= : Source ID to download from}
        {--extract : Extract the ZIP to the themes directory}';

    protected $description = 'Download a theme from an extension source';

    protected string $kind = 'theme';

    protected function replacesExistingDirectory(): bool
    {
        return false;
    }
}
