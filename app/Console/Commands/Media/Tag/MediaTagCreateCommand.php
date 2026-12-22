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

use App\Actions\Media\CreateMediaTagAction;

/**
 * Create a tag through the action the admin panel uses.
 */
class MediaTagCreateCommand extends AbstractMediaTagCommand
{
    protected $signature = 'dls:media:tag:create
                            {name : The name of the new tag}
                            {--as= : The member the change is recorded under (ID or e-mail address)}';

    protected $description = 'Create a media library tag';

    public function handle(): int
    {
        $actor = $this->resolveActor();
        if ($actor === null) {
            return self::FAILURE;
        }

        $name = (string) $this->argument('name');
        $done = $this->attempt(fn () => (new CreateMediaTagAction())->execute($actor, ['name' => $name]));
        if (! $done) {
            return self::FAILURE;
        }

        $this->info(__('admin/media/tag_command.created', ['tag' => (string) $this->findTag($name)?->name]));

        return self::SUCCESS;
    }
}
