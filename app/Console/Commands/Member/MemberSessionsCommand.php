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
use App\Services\Member\MemberSessionService;
use Illuminate\Console\Command;

/**
 * List a member's active sessions (#1412), as the admin panel shows them.
 * Each session is named by a handle that dls:member:logout --session takes;
 * the session ID itself is never printed.
 */
class MemberSessionsCommand extends Command
{
    use WorksWithMembers;

    protected $signature = 'dls:member:sessions
                            {member : The member, by ID, e-mail address or account name}
                            {--json : Print the sessions as JSON}';

    protected $description = 'List a member\'s active sessions';

    public function handle(MemberSessionService $sessions): int
    {
        $member = $this->requireMember((string) $this->argument('member'));
        if ($member === null) {
            return self::FAILURE;
        }

        if (! $sessions->isAvailable()) {
            $this->error(__('admin/members/member_command.sessions_unavailable'));

            return self::FAILURE;
        }

        $rows = array_map(fn (array $session): array => [
            'session' => $session['handle'],
            'device' => $session['device'],
            'ip_address' => $session['ip_address'],
            'started_at' => $this->isoDate($session['started_at']),
            'last_activity' => $this->isoDate($session['last_activity']),
        ], $sessions->forMember($member));

        if ($this->option('json')) {
            $this->printJson(['member' => $member->getKey(), 'sessions' => $rows]);

            return self::SUCCESS;
        }

        if ($rows === []) {
            $this->info(__('admin/members/member_command.no_sessions'));

            return self::SUCCESS;
        }

        $this->table(
            [__('admin/members/member_command.col_session'), __('admin/members/member_command.col_device'), 'IP', __('admin/members/member_command.col_last_activity')],
            array_map(fn (array $row): array => [$row['session'], $row['device'], $row['ip_address'], $row['last_activity']], $rows),
        );

        return self::SUCCESS;
    }
}
