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

return [
    'plugins_directory' => 'plugins', // Plugins directory

    /*
     * Where the per-plugin asset symlinks live. null means
     * public/assets/plugins, which is the answer everywhere but a test:
     * `dls:plugin:symlink remove --all` unlinks every entry it finds there,
     * so a test pointed at the real directory removes the checkout's own
     * links — silently, because the directory is gitignored (#653). A test
     * sets this to a throwaway directory instead. An absolute path is used
     * as given; a relative one is read from the public directory.
     */
    'asset_links_directory' => null,

    /*
     * Limits checked before a plugin or theme ZIP is extracted (upload, the
     * admin download and `dls:plugin:download --extract`). The sizes come from
     * the archive's directory, so an archive that would expand past them is
     * refused before anything is written. The ratio is the archive's total
     * uncompressed size over its size on disk; ordinary extension ZIPs stay far
     * below it.
     */
    'archive_limits' => [
        'max_uncompressed_bytes' => 256 * 1024 * 1024,
        'max_entries' => 20000,
        'max_compression_ratio' => 100,
    ],
];
