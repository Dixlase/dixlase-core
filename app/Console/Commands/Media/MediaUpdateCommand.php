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

use App\Actions\Media\UpdateMediaMetadataAction;
use App\Console\Commands\Media\Concerns\DescribesMedia;
use App\Console\Commands\Media\Concerns\WorksWithMedia;
use App\Contracts\Repositories\MediaRepositoryInterface;
use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Change a media file's caption, alt text or description (#1402), through
 * the action the admin panel uses.
 */
class MediaUpdateCommand extends Command
{
    use DescribesMedia;
    use WorksWithMedia;

    /** Option name => column, with the admin form's limits */
    private const FIELDS = [
        'caption' => ['caption', 255],
        'alt' => ['alt_text', 255],
        'description' => ['description', 1000],
    ];

    protected $signature = 'dls:media:update
                            {media : The file, by ID or by public path (/storage/media/<file>)}
                            {--as= : The member the change is recorded under (ID or e-mail address)}
                            {--caption= : A new caption; an empty value clears it}
                            {--alt= : A new alt text; an empty value clears it}
                            {--description= : A new description; an empty value clears it}
                            {--dry-run : Show what would change without changing it}
                            {--json : Print the file after the change as JSON}';

    protected $description = 'Change the caption, alt text or description of a file in the media library';

    public function handle(MediaRepositoryInterface $repository): int
    {
        $changes = [];
        foreach (self::FIELDS as $option => [$column]) {
            $value = $this->option($option);
            if ($value !== null) {
                $changes[$column] = trim((string) $value) === '' ? null : (string) $value;
            }
        }
        if ($changes === []) {
            $this->error(__('admin/media/media_command.nothing_to_change'));

            return self::FAILURE;
        }

        $rules = [];
        foreach (self::FIELDS as [$column, $max]) {
            $rules[$column] = 'nullable|string|max:'.$max;
        }
        $validator = Validator::make($changes, $rules);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $actor = $this->resolveActor();
        if ($actor === null) {
            return self::FAILURE;
        }

        $found = $this->resolveMedia([(string) $this->argument('media')]);
        if ($found === null) {
            return self::FAILURE;
        }
        /** @var Media $media */
        $media = $found->first();

        if ($this->option('dry-run')) {
            foreach ($changes as $column => $value) {
                $this->line(__('admin/media/media_command.would_change', [
                    'field' => $column,
                    'from' => (string) $media->getAttribute($column),
                    'to' => (string) $value,
                ]));
            }

            return self::SUCCESS;
        }

        // The action writes all three fields, so the ones not given keep
        // their current value
        $data = [];
        foreach (self::FIELDS as [$column]) {
            $data[$column] = array_key_exists($column, $changes) ? $changes[$column] : $media->getAttribute($column);
        }

        if (! $this->attempt(fn () => (new UpdateMediaMetadataAction($media, $repository))->execute($actor, $data))) {
            return self::FAILURE;
        }

        $media->refresh();
        if ($this->option('json')) {
            $this->printJson($this->describe($media));
        } else {
            $this->info(__('admin/media/media_command.updated', ['id' => $media->getKey(), 'name' => (string) $media->getAttribute('name')]));
        }

        return self::SUCCESS;
    }
}
