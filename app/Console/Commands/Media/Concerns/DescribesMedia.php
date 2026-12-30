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

namespace App\Console\Commands\Media\Concerns;

use App\Models\Media;
use App\Models\MediaTag;
use App\Models\Member;
use App\Services\Media\MediaImporter;
use Carbon\CarbonInterface;

/**
 * One media file as the dls:media:* commands print it (#1402).
 */
trait DescribesMedia
{
    /**
     * @return array<string, mixed>
     */
    protected function describe(Media $media): array
    {
        $media->loadMissing('tags');
        $uploader = Member::find($media->getAttribute('uploaded_by'));
        $created = $media->getAttribute('created_at');
        $updated = $media->getAttribute('updated_at');

        return [
            'id' => $media->getKey(),
            'name' => $media->getAttribute('name'),
            'type' => $media->getAttribute('type'),
            'file_size' => $media->getAttribute('file_size'),
            'width' => $media->getAttribute('width'),
            'height' => $media->getAttribute('height'),
            'path' => MediaImporter::pathOf($media),
            'url' => MediaImporter::urlOf($media),
            'caption' => $media->getAttribute('caption'),
            'alt_text' => $media->getAttribute('alt_text'),
            'description' => $media->getAttribute('description'),
            'tags' => $media->tags->map(fn (MediaTag $tag): string => (string) $tag->name)->values()->all(),
            'uploaded_by' => $uploader?->getAttribute('email'),
            'created_at' => $created instanceof CarbonInterface ? $created->toIso8601String() : null,
            'updated_at' => $updated instanceof CarbonInterface ? $updated->toIso8601String() : null,
        ];
    }

    /**
     * @param  mixed  $value
     */
    protected function printJson($value): void
    {
        $this->line((string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
