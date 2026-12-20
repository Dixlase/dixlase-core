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

use App\Actions\Media\DeleteMediaTagAction;

/**
 * Delete a tag through the action the admin panel uses. The files stay in
 * the library; only the tag is taken off them.
 */
class MediaTagDeleteCommand extends AbstractMediaTagCommand
{
    protected $signature = 'dls:media:tag:delete
                            {tag : The name of the tag}
                            {--as= : The member the change is recorded under (ID or e-mail address)}
                            {--dry-run : Show what would be deleted without deleting it}
                            {--force : Delete without asking for confirmation}';

    protected $description = 'Delete a media library tag (the files stay)';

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

        $name = (string) $tag->name;
        $count = $tag->media()->count();

        if ($this->option('dry-run')) {
            $this->info(__('admin/media/tag_command.would_delete', ['tag' => $name, 'count' => $count]));

            return self::SUCCESS;
        }

        if (! $this->option('force')
            && ! $this->confirm(__('admin/media/tag_command.confirm_delete', ['tag' => $name, 'count' => $count]))) {
            $this->warn(__('admin/media/tag_command.cancelled'));

            return self::FAILURE;
        }

        if (! $this->attempt(fn () => (new DeleteMediaTagAction($tag))->execute($actor, []))) {
            return self::FAILURE;
        }

        $this->info(__('admin/media/tag_command.deleted', ['tag' => $name, 'count' => $count]));

        return self::SUCCESS;
    }
}
