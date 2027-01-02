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

namespace App\Services\Media;

use App\Models\MediaSetting;

/**
 * The file types and size the media library accepts (#902)
 *
 * Read from the media settings, with the defaults the upload form has always
 * used. Shared by the admin upload request and {@see MediaImporter}, so a
 * file refused on one path is refused on the other.
 *
 * @api
 */
class MediaUploadLimits
{
    /** @var list<string> */
    public const DEFAULT_FILE_TYPES = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];

    public const DEFAULT_MAX_FILE_SIZE_KB = 2048;

    /**
     * The file categories that carry their own size limit in the settings
     *
     * @var list<string>
     */
    public const SIZE_CATEGORIES = ['image', 'video', 'document', 'archive'];

    /**
     * Allowed file extensions, lower case
     *
     * An empty list saved in the settings means no file type is allowed, so
     * every upload is refused (#1506). The defaults apply only when the
     * setting has never been stored or cannot be read.
     *
     * @return list<string>
     */
    public function allowedFileTypes(): array
    {
        $value = MediaSetting::where('name', 'allowed_file_types')->value('value');
        $types = $value ? json_decode((string) $value, true) : null;

        if (! is_array($types)) {
            return self::DEFAULT_FILE_TYPES;
        }

        return array_values(array_map(fn ($type): string => strtolower((string) $type), $types));
    }

    /**
     * The `accept` attribute for a file input offering these extensions (#1579)
     *
     * An allowed jpg also accepts .jpeg files, so the list carries .jpeg as
     * well; otherwise a browser that filters its file dialog by `accept`
     * hides *.jpeg files that the upload would take.
     *
     * @param  list<string>  $extensions  Allowed extensions, as {@see allowedFileTypes()} gives them
     */
    public static function acceptAttribute(array $extensions): string
    {
        $extensions = array_map(fn ($extension): string => strtolower((string) $extension), $extensions);

        if (in_array('jpg', $extensions, true)) {
            $extensions[] = 'jpeg';
        }

        return implode(',', array_map(fn (string $extension): string => '.'.$extension, array_values(array_unique($extensions))));
    }

    /**
     * Largest accepted file of this extension, in kilobytes (#1179)
     *
     * The per-type limit from the media settings — the same value
     * {@see MediaSecurityService} checks — so the form and the security
     * check agree on what fits.
     */
    public function maxFileSizeKbFor(string $extension): int
    {
        $security = app(MediaSecurityService::class);

        return $security->getSizeLimitForCategory($security->getFileCategory($extension));
    }

    /**
     * Largest accepted file of any type, in kilobytes
     *
     * The highest of the per-type limits. A file is held to the limit for its
     * own type through {@see maxFileSizeKbFor()}; this is the ceiling for a
     * caller that does not know the type yet.
     */
    public function maxFileSizeKb(): int
    {
        return max(array_map(
            fn (string $category): int => app(MediaSecurityService::class)->getSizeLimitForCategory($category),
            self::SIZE_CATEGORIES,
        ));
    }
}
