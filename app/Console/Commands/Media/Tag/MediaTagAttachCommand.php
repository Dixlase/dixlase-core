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
use App\Models\MediaTag;

/**
 * Add a tag to files, one UpdateMediaTagsAction per file as the admin
 * panel's bulk change does. A tag that does not exist yet is created, as
 * the tag input does.
 */
class MediaTagAttachCommand extends AbstractMediaTagCommand
{
    protected $signature = 'dls:media:tag:attach
                            {tag : The name of the tag (created when it does not exist)}
                            {media* : The files, each by ID or by public path (/storage/media/<file>)}
                            {--as= : The member the change is recorded under (ID or e-mail address)}
                            {--dry-run : Show what would change without changing it}';

    protected $description = 'Add a tag to media library files';

    public function handle(): int
    {
        $actor = $this->resolveActor();
        if ($actor === null) {
            return self::FAILURE;
        }

        $name = MediaTag::normalizeName((string) $this->argument('tag'));
        if ($name === '') {
            $this->error(__('admin/media/tags.error.name_required'));

            return self::FAILURE;
        }
        if (mb_strlen($name) > MediaTag::MAX_NAME_LENGTH) {
            $this->error(__('admin/media/tag_command.name_too_long', ['max' => MediaTag::MAX_NAME_LENGTH]));

            return self::FAILURE;
        }

        /** @var list<string> $references */
        $references = array_map('strval', (array) $this->argument('media'));
        $media = $this->resolveMedia($references);
        if ($media === null) {
            return self::FAILURE;
        }

        $tag = $this->findTag($name);
        $pending = $media->reject(fn (Media $item): bool => $tag !== null && $item->tags()->whereKey($tag->getKey())->exists());
        $unchanged = $media->count() - $pending->count();

        if ($this->option('dry-run')) {
            if ($tag === null) {
                $this->line(__('admin/media/tag_command.would_create', ['tag' => $name]));
            }
            foreach ($pending as $item) {
                $this->line(__('admin/media/tag_command.would_attach', ['tag' => $name, 'id' => $item->getKey(), 'name' => (string) $item->getAttribute('name')]));
            }
            $this->info(__('admin/media/tag_command.attach_summary_dry', ['tag' => $name, 'changed' => $pending->count(), 'unchanged' => $unchanged]));

            return self::SUCCESS;
        }

        $changed = 0;
        foreach ($pending as $item) {
            $done = $this->attempt(function () use ($item, $actor, $name, &$changed): void {
                $result = (new UpdateMediaTagsAction($item))->execute($actor, ['add' => [$name]]);
                if ($result->metadata['changed'] ?? false) {
                    $changed++;
                }
            });
            if (! $done) {
                return self::FAILURE;
            }
        }

        $this->info(__('admin/media/tag_command.attach_summary', ['tag' => $name, 'changed' => $changed, 'unchanged' => $media->count() - $changed]));

        return self::SUCCESS;
    }
}
