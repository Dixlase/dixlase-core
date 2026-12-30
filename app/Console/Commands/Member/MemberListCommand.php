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
use App\Models\Member;
use Illuminate\Console\Command;

/**
 * List members (#1412), filtered as the admin panel's member list is.
 */
class MemberListCommand extends Command
{
    use WorksWithMembers;

    protected $signature = 'dls:member:list
                            {--role= : Only members with this role (super_admin, admin, editor, contributor, guest)}
                            {--status= : Only active or only inactive members}
                            {--search= : Only members whose account name, display name or e-mail address contains this}
                            {--limit=50 : The most members to print}
                            {--json : Print the members as JSON}';

    protected $description = 'List members';

    public function handle(): int
    {
        $query = Member::query()->orderBy('id');

        if ((string) $this->option('role') !== '') {
            $role = $this->parseRole((string) $this->option('role'));
            if ($role === null) {
                $this->error(__('admin/members/member_command.invalid_role', ['role' => (string) $this->option('role')]));

                return self::FAILURE;
            }
            $query->where('role', $role->value);
        }

        if ((string) $this->option('status') !== '') {
            $status = $this->parseStatus((string) $this->option('status'));
            if ($status === null) {
                $this->error(__('admin/members/member_command.invalid_status', ['status' => (string) $this->option('status')]));

                return self::FAILURE;
            }
            $query->where('status', $status->value);
        }

        $search = trim((string) $this->option('search'));
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($like): void {
                $q->where('account_name', 'like', $like)
                    ->orWhere('display_name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $limit = max(1, (int) $this->option('limit'));
        $total = (clone $query)->count();
        $members = $query->limit($limit)->get()->map(fn (Member $member): array => $this->describe($member))->all();

        if ($this->option('json')) {
            $this->printJson(['total' => $total, 'members' => $members]);

            return self::SUCCESS;
        }

        if ($members === []) {
            $this->info(__('admin/members/member_command.none'));

            return self::SUCCESS;
        }

        $this->table(
            ['ID', __('admin/members/member_command.col_account'), __('admin/members/member_command.col_email'), __('admin/members/member_command.col_role'), __('admin/members/member_command.col_status')],
            array_map(fn (array $m): array => [$m['id'], $m['account_name'], $m['email'], $m['role'], $m['status']], $members),
        );
        if ($total > count($members)) {
            $this->line(__('admin/members/member_command.more', ['shown' => count($members), 'total' => $total]));
        }

        return self::SUCCESS;
    }
}
