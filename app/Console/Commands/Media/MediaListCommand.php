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

namespace App\Console\Commands\Media;

use App\Console\Commands\Media\Concerns\DescribesMedia;
use App\Console\Commands\Media\Concerns\WorksWithMedia;
use App\Contracts\Repositories\MediaRepositoryInterface;
use App\Models\Media;
use Illuminate\Console\Command;

/**
 * List the media library, with the filters of the admin list (#1402).
 */
class MediaListCommand extends Command
{
    use DescribesMedia;
    use WorksWithMedia;

    protected $signature = 'dls:media:list
                            {--search= : Only files whose name, caption, alt text, description or tag contains this}
                            {--type= : Only this kind of file: image, video, audio, document, or the start of a MIME type}
                            {--tag= : Only files with this tag}
                            {--untagged : Only files without a tag}
                            {--limit=50 : The most files to show, newest first}
                            {--json : Print the files as JSON}';

    protected $description = 'List the files in the media library, newest first';

    public function handle(MediaRepositoryInterface $repository): int
    {
        $limit = (int) $this->option('limit');
        if ($limit < 1) {
            $this->error(__('admin/media/media_command.invalid_limit'));

            return self::FAILURE;
        }

        $filters = array_filter([
            'search' => (string) $this->option('search'),
            'type' => (string) $this->option('type'),
        ], fn (string $value): bool => $value !== '');

        if ($this->option('untagged')) {
            $filters['untagged'] = true;
        } elseif ((string) $this->option('tag') !== '') {
            $tag = $this->requireTag((string) $this->option('tag'));
            if ($tag === null) {
                return self::FAILURE;
            }
            $filters['tag'] = (int) $tag->getKey();
        }

        $page = $repository->paginate($limit, $filters, 'created_at', 'desc');
        /** @var list<Media> $items */
        $items = $page->items();

        if ($this->option('json')) {
            $this->printJson([
                'total' => $page->total(),
                'files' => array_map(fn (Media $media): array => $this->describe($media), $items),
            ]);

            return self::SUCCESS;
        }

        if ($items === []) {
            $this->info(__('admin/media/media_command.no_files'));

            return self::SUCCESS;
        }

        $this->table([
            __('admin/media/media_command.column_id'),
            __('admin/media/media_command.column_name'),
            __('admin/media/media_command.column_type'),
            __('admin/media/media_command.column_size'),
            __('admin/media/media_command.column_path'),
            __('admin/media/media_command.column_tags'),
        ], array_map(function (Media $media): array {
            $row = $this->describe($media);

            return [$row['id'], $row['name'], $row['type'], (string) $media->getAttribute('formatted_file_size'), $row['path'], implode(', ', $row['tags'])];
        }, $items));

        $this->info(__('admin/media/media_command.list_summary', ['shown' => count($items), 'total' => $page->total()]));

        return self::SUCCESS;
    }
}
