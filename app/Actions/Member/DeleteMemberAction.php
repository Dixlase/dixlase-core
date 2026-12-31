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

namespace App\Actions\Member;

use App\Actions\AbstractAction;
use App\Actors\MemberActor;
use App\Contracts\Action\Actor;
use App\DTO\Action\ActionResult;
use App\Enums\Permission;
use App\Models\Member;
use App\Services\Member\MemberHierarchyGuard;

/**
 * Delete a member account
 *
 * Prevents deletion of the initial admin (ID=1) and of the acting member's
 * own account (issue #1477); the failure's metadata carries the reason.
 */
class DeleteMemberAction extends AbstractAction
{
    public function __construct(
        protected readonly Member $member,
    ) {}

    protected function requiredPermission(): ?Permission
    {
        return Permission::MEMBERS_DELETE;
    }

    protected function auditAction(): string
    {
        return 'member.deleted';
    }

    protected function auditCategory(): string
    {
        return 'account';
    }

    protected function useTransaction(): bool
    {
        return false;
    }

    protected function handle(Actor $actor, array $data): ActionResult
    {
        if ($this->member->id === 1) {
            return ActionResult::failure('Cannot delete the initial admin account.', ['reason' => 'initial_admin']);
        }

        if ($actor->getActorType() === 'member' && $actor->getActorId() === $this->member->id) {
            return ActionResult::failure('Cannot delete your own account.', ['reason' => 'self']);
        }

        // The same rule the edit, session and security screens apply: a
        // member may not act on a member ranked above them.
        if ($actor instanceof MemberActor
            && MemberHierarchyGuard::rank($this->member) > MemberHierarchyGuard::rank($actor->getMember())) {
            return ActionResult::failure('Cannot delete a member who holds a higher role.', ['reason' => 'hierarchy']);
        }

        $label = $this->member->display_name ?? $this->member->account_name;

        $this->member->delete();

        return new ActionResult(
            success: true,
            targetType: Member::class,
            targetId: $this->member->id,
            targetLabel: $label,
        );
    }
}
