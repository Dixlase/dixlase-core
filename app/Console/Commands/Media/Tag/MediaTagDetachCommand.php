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

use App\Actions\Media\UpdateMediaTagsAction;
use App\Models\Media;

/**
 * Take a tag off files, one UpdateMediaTagsAction per file as the admin
 * panel's bulk change does. The tag itself stays, even with no files.
 */
class MediaTagDetachCommand extends AbstractMediaTagCommand
{
    protected $signature = 'dls:media:tag:detach
                            {tag : The name of the tag}
                            {media* : The files, each by ID or by public path (/storage/media/<file>)}
                            {--as= : The member the change is recorded under (ID or e-mail address)}
                            {--dry-run : Show what would change without changing it}';

    protected $description = 'Remove a tag from media library files';

    public function handle(): int
    {
        $actor = $this->resolveActor();
        if ($actor === null) {
            return self::FAILURE;
        }

        $tag = $this->requireTag((string) $this->argument('tag'));
        if ($tag === null) {
            return self::FAILURE;
        }

        /** @var list<string> $references */
        $references = array_map('strval', (array) $this->argument('media'));
        $media = $this->resolveMedia($references);
        if ($media === null) {
            return self::FAILURE;
        }

        $name = (string) $tag->name;
        $pending = $media->filter(fn (Media $item): bool => $item->tags()->whereKey($tag->getKey())->exists());
        $unchanged = $media->count() - $pending->count();

        if ($this->option('dry-run')) {
            foreach ($pending as $item) {
                $this->line(__('admin/media/tag_command.would_detach', ['tag' => $name, 'id' => $item->getKey(), 'name' => (string) $item->getAttribute('name')]));
            }
            $this->info(__('admin/media/tag_command.detach_summary_dry', ['tag' => $name, 'changed' => $pending->count(), 'unchanged' => $unchanged]));

            return self::SUCCESS;
        }

        $changed = 0;
        foreach ($pending as $item) {
            $done = $this->attempt(function () use ($item, $actor, $tag, &$changed): void {
                $result = (new UpdateMediaTagsAction($item))->execute($actor, ['remove' => [(int) $tag->getKey()]]);
                if ($result->metadata['changed'] ?? false) {
                    $changed++;
                }
            });
            if (! $done) {
                return self::FAILURE;
            }
        }

        $this->info(__('admin/media/tag_command.detach_summary', ['tag' => $name, 'changed' => $changed, 'unchanged' => $media->count() - $changed]));

        return self::SUCCESS;
    }
}
