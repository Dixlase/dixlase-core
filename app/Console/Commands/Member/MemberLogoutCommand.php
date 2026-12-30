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

use App\Console\Commands\Member\Concerns\WorksWithMembers;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Services\Member\MemberHierarchyGuard;
use App\Services\Member\MemberSecurityAudit;
use App\Services\Member\MemberSessionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Sign a member out (#1412): one session, or all of them, as the admin
 * panel's session list and "force logout" do. Remember-me cookies stop
 * working too.
 */
class MemberLogoutCommand extends Command
{
    use WorksWithMembers;

    protected $signature = 'dls:member:logout
                            {member : The member, by ID, e-mail address or account name}
                            {--session= : End only this session (the handle dls:member:sessions prints)}
                            {--as= : The member the sign-out is recorded under (ID, e-mail address or account name)}
                            {--json : Print the result as JSON}';

    protected $description = 'Sign a member out of one session or all of them';

    public function handle(MemberSessionService $sessions): int
    {
        $actor = $this->resolveActor(Permission::MEMBERS_UPDATE);
        if ($actor === null) {
            return self::FAILURE;
        }

        $member = $this->requireMember((string) $this->argument('member'));
        if ($member === null) {
            return self::FAILURE;
        }

        if (! $this->attempt(fn () => MemberHierarchyGuard::assertCanManage($actor->getMember(), $member))) {
            return self::FAILURE;
        }

        if (! $sessions->isAvailable()) {
            $this->error(__('admin/members/member_command.sessions_unavailable'));

            return self::FAILURE;
        }

        // The audit records read the acting member from the guard
        Auth::guard('member')->setUser($actor->getMember());

        $handle = trim((string) $this->option('session'));
        if ($handle !== '') {
            if (! $sessions->revoke($member, $handle)) {
                $this->error(__('admin/members/member_command.session_not_found', ['session' => $handle]));

                return self::FAILURE;
            }
            $ended = 1;
        } else {
            $ended = DB::table(MemberSessionService::TABLE)->where('member_id', $member->getKey())->delete();
            $member->forceFill(['remember_token' => null])->saveQuietly();
            MemberSecurityAudit::record(AuditLog::ACTION_FORCED_LOGOUT, $member, ['sessions' => $ended]);
        }

        if ($this->option('json')) {
            $this->printJson(['member' => $member->getKey(), 'sessions_ended' => $ended]);

            return self::SUCCESS;
        }

        $this->info(__('admin/members/member_command.logged_out', ['id' => $member->getKey(), 'count' => $ended]));

        return self::SUCCESS;
    }
}
