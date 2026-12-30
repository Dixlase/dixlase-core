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

use App\Actions\Member\UpdateMemberAction;
use App\Console\Commands\Member\Concerns\WorksWithMembers;
use App\Enums\Locale;
use App\Enums\Permission;
use App\Services\Member\MemberHierarchyGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Change a member (#1412), through the action the admin panel uses, so the
 * role hierarchy, the initial admin's protection and the audit log apply.
 * Only the options given change. The password is changed by the member, or
 * with dls:security:reset-password.
 */
class MemberUpdateCommand extends Command
{
    use WorksWithMembers;

    protected $signature = 'dls:member:update
                            {member : The member, by ID, e-mail address or account name}
                            {--display-name= : The name shown in the admin panel (empty clears it)}
                            {--email= : A new e-mail address}
                            {--role= : super_admin, admin, editor, contributor or guest}
                            {--status= : active or inactive (inactive also signs the member out)}
                            {--locale= : ja or en (empty uses the site default)}
                            {--description= : A note about the member (empty clears it)}
                            {--as= : The member the change is recorded under (ID, e-mail address or account name)}
                            {--dry-run : Show what would change without changing it}
                            {--json : Print the member after the change as JSON}';

    protected $description = 'Change a member';

    public function handle(): int
    {
        $actor = $this->resolveActor(Permission::MEMBERS_UPDATE);
        if ($actor === null) {
            return self::FAILURE;
        }

        $member = $this->requireMember((string) $this->argument('member'));
        if ($member === null) {
            return self::FAILURE;
        }

        $data = [];
        foreach (['display-name' => 'display_name', 'email' => 'email', 'locale' => 'locale', 'description' => 'description'] as $option => $field) {
            if ($this->option($option) !== null) {
                $value = trim((string) $this->option($option));
                $data[$field] = $value === '' ? null : $value;
            }
        }
        if ($this->option('role') !== null) {
            $role = $this->parseRole((string) $this->option('role'));
            if ($role === null) {
                $this->error(__('admin/members/member_command.invalid_role', ['role' => (string) $this->option('role')]));

                return self::FAILURE;
            }
            $data['role'] = $role->value;
        }
        if ($this->option('status') !== null) {
            $status = $this->parseStatus((string) $this->option('status'));
            if ($status === null) {
                $this->error(__('admin/members/member_command.invalid_status', ['status' => (string) $this->option('status')]));

                return self::FAILURE;
            }
            $data['status'] = $status->value;
        }

        if ($data === []) {
            $this->error(__('admin/members/member_command.nothing_to_change'));

            return self::FAILURE;
        }

        $validator = Validator::make($data, [
            'email' => ['sometimes', 'required', 'email',
                Rule::unique('members', 'email')->ignore($member->getKey())->whereNull('deleted_at')],
            'display_name' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'locale' => ['nullable', Rule::in(Locale::values())],
        ]);
        if (! $this->attempt(function () use ($validator, $actor, $member, $data): void {
            $validator->validate();
            MemberHierarchyGuard::assertCanUpdate($actor->getMember(), $member, $data);
        })) {
            return self::FAILURE;
        }

        $before = $this->describe($member);
        foreach ($data as $field => $value) {
            $this->line(__('admin/members/member_command.change', [
                'field' => $field,
                'from' => $this->shown($before[$field] ?? null),
                'to' => $this->shown($this->shownValue($field, $value)),
            ]));
        }

        if ($this->option('dry-run')) {
            $this->info(__('admin/members/member_command.dry_run'));

            return self::SUCCESS;
        }

        if (! $this->attempt(fn () => (new UpdateMemberAction($member))->execute($actor, $data))) {
            return self::FAILURE;
        }

        $member->refresh();
        if ($this->option('json')) {
            $this->printJson($this->describe($member));

            return self::SUCCESS;
        }

        $this->info(__('admin/members/member_command.updated', ['id' => $member->getKey()]));

        return self::SUCCESS;
    }

    private function shownValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'role' => $this->parseRole((string) $value)?->translationKey(),
            'status' => $this->parseStatus((string) $value) !== null ? strtolower($this->parseStatus((string) $value)->name) : $value,
            default => $value,
        };
    }

    private function shown(mixed $value): string
    {
        return $value === null || $value === '' ? '-' : (string) $value;
    }
}
