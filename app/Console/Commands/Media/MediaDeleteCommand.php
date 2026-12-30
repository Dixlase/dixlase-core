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

use App\Actions\Media\DeleteMediaAction;
use App\Console\Commands\Media\Concerns\WorksWithMedia;
use App\Enums\Permission;
use App\Models\Media;
use Illuminate\Console\Command;

/**
 * Delete files from the media library (#1402), through the action the
 * admin panel uses, so the stored file goes too and the deletion is in the
 * audit log.
 */
class MediaDeleteCommand extends Command
{
    use WorksWithMedia;

    protected $signature = 'dls:media:delete
                            {media* : The files, each by ID or by public path (/storage/media/<file>)}
                            {--as= : The member the deletion is recorded under (ID or e-mail address)}
                            {--dry-run : Show what would be deleted without deleting it}
                            {--force : Delete without asking}
                            {--json : Print the deleted files as JSON}';

    protected $description = 'Delete files from the media library, with their stored files';

    public function handle(): int
    {
        $actor = $this->resolveActor(Permission::MEDIA_DELETE, 'admin/media/media_command.not_allowed_delete');
        if ($actor === null) {
            return self::FAILURE;
        }

        /** @var list<string> $references */
        $references = array_map('strval', (array) $this->argument('media'));
        $media = $this->resolveMedia($references);
        if ($media === null) {
            return self::FAILURE;
        }

        foreach ($media as $item) {
            $this->line(__('admin/media/media_command.'.($this->option('dry-run') ? 'would_delete' : 'to_delete'), [
                'id' => $item->getKey(),
                'name' => (string) $item->getAttribute('name'),
            ]));
        }

        if ($this->option('dry-run')) {
            $this->info(__('admin/media/media_command.delete_summary_dry', ['count' => $media->count()]));

            return self::SUCCESS;
        }

        if (! $this->option('force')
            && ! $this->confirm(__('admin/media/media_command.confirm_delete', ['count' => $media->count()]))) {
            $this->warn(__('admin/media/media_command.cancelled'));

            return self::FAILURE;
        }

        $deleted = [];
        foreach ($media as $item) {
            $entry = ['id' => $item->getKey(), 'name' => (string) $item->getAttribute('name')];
            if (! $this->attempt(fn () => (new DeleteMediaAction($item))->execute($actor, []))) {
                $this->reportDeleted($deleted);

                return self::FAILURE;
            }
            $deleted[] = $entry;
        }

        $this->reportDeleted($deleted);

        return self::SUCCESS;
    }

    /**
     * @param  list<array{id: mixed, name: string}>  $deleted
     */
    private function reportDeleted(array $deleted): void
    {
        if ($this->option('json')) {
            $this->line((string) json_encode(['deleted' => $deleted], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return;
        }

        $this->info(__('admin/media/media_command.deleted', ['count' => count($deleted)]));
    }
}
