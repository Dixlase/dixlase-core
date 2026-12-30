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

namespace App\Console\Commands\Member\Concerns;

use App\Actors\MemberActor;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\Permission;
use App\Models\Member;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * What the dls:member:* commands share (#1412): finding a member, the
 * acting member, and one member as the commands print it.
 */
trait WorksWithMembers
{
    /**
     * A member by ID, e-mail address or account name.
     */
    protected function findMember(string $identifier): ?Member
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        if (ctype_digit($identifier)) {
            return Member::find((int) $identifier);
        }

        return Member::where(str_contains($identifier, '@') ? 'email' : 'account_name', $identifier)->first();
    }

    /**
     * The member an argument names, or null after printing that there is none.
     */
    protected function requireMember(string $identifier): ?Member
    {
        $member = $this->findMember($identifier);
        if (! $member instanceof Member) {
            $this->error(__('admin/members/member_command.member_not_found', ['identifier' => $identifier]));
        }

        return $member;
    }

    /**
     * The member named by --as, as an actor that holds the permission, or null
     * after printing why not.
     */
    protected function resolveActor(Permission $permission): ?MemberActor
    {
        $identifier = trim((string) $this->option('as'));
        if ($identifier === '') {
            $this->error(__('admin/members/member_command.actor_required'));

            return null;
        }

        $member = $this->findMember($identifier);
        if (! $member instanceof Member) {
            $this->error(__('admin/members/member_command.member_not_found', ['identifier' => $identifier]));

            return null;
        }

        if ($member->getAttribute('status') !== MemberStatus::Active) {
            $this->error(__('admin/members/member_command.actor_inactive', ['identifier' => $identifier]));

            return null;
        }

        $actor = new MemberActor($member);

        // Checked here as well as in the action, so a dry run refuses the
        // same member the real run would
        if (! $actor->hasPermission($permission)) {
            $this->error(__('admin/members/member_command.not_allowed', ['member' => (string) $member->getAttribute('email')]));

            return null;
        }

        return $actor;
    }

    /**
     * Run an action, printing why it was refused.
     */
    protected function attempt(callable $change): bool
    {
        try {
            $change();

            return true;
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $message) {
                $this->error($message);
            }
        } catch (AuthorizationException $e) {
            $this->error($e->getMessage());
        }

        return false;
    }

    /**
     * A role by its name (admin, editor, ...) or its number.
     */
    protected function parseRole(string $value): ?MemberRole
    {
        $value = strtolower(trim($value));
        foreach (MemberRole::cases() as $role) {
            if ($value === $role->translationKey() || $value === (string) $role->value) {
                return $role;
            }
        }

        return null;
    }

    /**
     * A status by its name (active, inactive) or its number.
     */
    protected function parseStatus(string $value): ?MemberStatus
    {
        return match (strtolower(trim($value))) {
            'active', '1' => MemberStatus::Active,
            'inactive', '0' => MemberStatus::Inactive,
            default => null,
        };
    }

    /**
     * One member as the commands print it. Never the password, tokens or
     * two-factor secrets.
     *
     * @return array<string, mixed>
     */
    protected function describe(Member $member): array
    {
        $role = $member->getAttribute('role');
        $status = $member->getAttribute('status');
        $locale = $member->getAttribute('locale');

        return [
            'id' => $member->getKey(),
            'account_name' => $member->getAttribute('account_name'),
            'display_name' => $member->getAttribute('display_name'),
            'email' => $member->getAttribute('email'),
            'email_verified' => $member->hasVerifiedEmail(),
            'role' => $role instanceof MemberRole ? $role->translationKey() : $role,
            'status' => $status instanceof MemberStatus ? strtolower($status->name) : $status,
            'locale' => $locale instanceof \BackedEnum ? $locale->value : $locale,
            'description' => $member->getAttribute('description'),
            'last_login_at' => $this->isoDate($member->getAttribute('last_login_at')),
            'created_at' => $this->isoDate($member->getAttribute('created_at')),
            'updated_at' => $this->isoDate($member->getAttribute('updated_at')),
        ];
    }

    protected function isoDate(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toIso8601String();
        }

        return $value === null || $value === '' ? null : (string) $value;
    }

    protected function printJson(mixed $value): void
    {
        $this->line((string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
