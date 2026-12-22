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

namespace App\Console\Commands\Media\Tag;

use App\Models\MediaTag;

/**
 * Every tag of the media library with the number of files that carry it,
 * as the admin panel's tag page shows them.
 */
class MediaTagListCommand extends AbstractMediaTagCommand
{
    protected $signature = 'dls:media:tag:list
                            {--json : Print the tags as JSON}';

    protected $description = 'List the media library tags with their file counts';

    public function handle(): int
    {
        $tags = [];
        foreach (MediaTag::withMediaCount()->get() as $tag) {
            $tags[] = [
                'id' => (int) $tag->getKey(),
                'name' => (string) $tag->name,
                'count' => (int) $tag->getAttribute('media_count'),
            ];
        }

        if ($this->option('json')) {
            $this->line((string) json_encode($tags, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        if ($tags === []) {
            $this->info(__('admin/media/tag_command.no_tags'));

            return self::SUCCESS;
        }

        $this->table([
            __('admin/media/tag_command.column_id'),
            __('admin/media/tag_command.column_name'),
            __('admin/media/tag_command.column_count'),
        ], array_map(fn (array $tag): array => [$tag['id'], $tag['name'], $tag['count']], $tags));

        return self::SUCCESS;
    }
}
