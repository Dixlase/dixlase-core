<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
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

namespace App\Actions\Content;

use App\Actions\AbstractAction;
use App\Contracts\Action\Actor;
use App\Contracts\Content\PublishesFileContent;
use App\DTO\Action\ActionResult;
use App\Enums\Permission;
use App\Services\Content\FileContentPublisher;
use Illuminate\Database\Eloquent\Model;

/**
 * Discard the changes made to the files of file-stored content
 *
 * Writes the published copy back to the files, so the change made outside
 * the admin is gone and nothing is waiting any more, and audits it as
 * `{prefix}.file_change_discarded`. The published copy and the site do not
 * change. Fails when the files hold nothing that is not published already.
 *
 * Together with {@see PublishFileContentAction} it is the decision the edit
 * screen asks for before the content can be edited again (#1386).
 */
class DiscardFileContentAction extends AbstractAction
{
    /** @var list<string> */
    private array $parts = [];

    private string $discardedHash = '';

    /**
     * @param  PublishesFileContent&Model  $model
     * @param  Permission|null  $permission  The permission the owner requires to edit the content
     */
    public function __construct(
        protected readonly PublishesFileContent $model,
        protected readonly ?Permission $permission,
        protected readonly FileContentPublisher $publisher,
    ) {}

    protected function requiredPermission(): ?Permission
    {
        return $this->permission;
    }

    protected function auditAction(): string
    {
        return $this->model->fileContentAuditPrefix().'.file_change_discarded';
    }

    protected function useTransaction(): bool
    {
        return false;
    }

    protected function handle(Actor $actor, array $data): ActionResult
    {
        if ($this->publisher->pendingChanges($this->model) === []) {
            return ActionResult::failure(__('common.file_changes.nothing_to_discard'));
        }

        $files = $this->publisher->readFiles($this->model);
        $this->parts = $this->publisher->changedParts($this->model, $files);
        $this->discardedHash = FileContentPublisher::hash($files);

        $this->publisher->writeBack($this->model);

        return ActionResult::success($this->model);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildAuditContext(array $data, ActionResult $result): array
    {
        return [
            'parts' => $this->parts,
            // The files' hash before they were written back: it matches the
            // file_changed entry's file_hash, so the two entries pair up.
            'discarded_hash' => $this->discardedHash,
            'published_hash' => FileContentPublisher::hash(
                $this->publisher->publishedParts($this->model),
            ),
        ];
    }
}
