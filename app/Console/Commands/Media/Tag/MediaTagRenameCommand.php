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

use App\Actions\Media\RenameMediaTagAction;

/**
 * Rename a tag through the action the admin panel uses. The files keep it.
 */
class MediaTagRenameCommand extends AbstractMediaTagCommand
{
    protected $signature = 'dls:media:tag:rename
                            {tag : The current name of the tag}
                            {name : The new name}
                            {--as= : The member the change is recorded under (ID or e-mail address)}';

    protected $description = 'Rename a media library tag';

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

        $from = (string) $tag->name;
        $done = $this->attempt(fn () => (new RenameMediaTagAction($tag))->execute($actor, ['name' => (string) $this->argument('name')]));
        if (! $done) {
            return self::FAILURE;
        }

        $this->info(__('admin/media/tag_command.renamed', ['from' => $from, 'to' => (string) $tag->refresh()->name]));

        return self::SUCCESS;
    }
}
