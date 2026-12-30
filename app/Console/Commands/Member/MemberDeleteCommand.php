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

namespace App\Console\Commands\Member;

use App\Actions\Member\DeleteMemberAction;
use App\Console\Commands\Member\Concerns\WorksWithMembers;
use App\Enums\Permission;
use App\Services\Member\MemberHierarchyGuard;
use Illuminate\Console\Command;

/**
 * Delete a member (#1412), through the action the admin panel uses. The
 * initial admin cannot be deleted, nor a member ranked above the actor.
 */
class MemberDeleteCommand extends Command
{
    use WorksWithMembers;

    protected $signature = 'dls:member:delete
                            {member : The member, by ID, e-mail address or account name}
                            {--as= : The member the deletion is recorded under (ID, e-mail address or account name)}
                            {--dry-run : Show what would be deleted without deleting it}
                            {--force : Delete without asking}
                            {--json : Print the deleted member as JSON}';

    protected $description = 'Delete a member';

    public function handle(): int
    {
        $actor = $this->resolveActor(Permission::MEMBERS_DELETE);
        if ($actor === null) {
            return self::FAILURE;
        }

        $member = $this->requireMember((string) $this->argument('member'));
        if ($member === null) {
            return self::FAILURE;
        }

        if ($member->getKey() === MemberHierarchyGuard::INITIAL_ADMIN_ID) {
            $this->error(__('admin/members/member_command.initial_admin'));

            return self::FAILURE;
        }
        if ($member->getKey() === $actor->getMember()->getKey()) {
            $this->error(__('admin/members/member_command.not_self'));

            return self::FAILURE;
        }
        if (! $this->attempt(fn () => MemberHierarchyGuard::assertCanManage($actor->getMember(), $member))) {
            return self::FAILURE;
        }

        $details = $this->describe($member);
        $this->line(__('admin/members/member_command.'.($this->option('dry-run') ? 'would_delete' : 'to_delete'), [
            'id' => $details['id'], 'account' => $details['account_name'], 'email' => $details['email'],
        ]));

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm(__('admin/members/member_command.confirm_delete'))) {
            $this->warn(__('admin/members/member_command.cancelled'));

            return self::FAILURE;
        }

        $result = null;
        if (! $this->attempt(function () use (&$result, $member, $actor): void {
            $result = (new DeleteMemberAction($member))->execute($actor, []);
        })) {
            return self::FAILURE;
        }
        if ($result === null || ! $result->success) {
            $this->error(__('admin/members/member_command.initial_admin'));

            return self::FAILURE;
        }

        if ($this->option('json')) {
            $this->printJson(['deleted' => $details]);

            return self::SUCCESS;
        }

        $this->info(__('admin/members/member_command.deleted', ['id' => $details['id']]));

        return self::SUCCESS;
    }
}
