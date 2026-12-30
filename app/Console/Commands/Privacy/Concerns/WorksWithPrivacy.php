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

namespace App\Console\Commands\Privacy\Concerns;

use App\Contracts\Site\SiteContextInterface;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Member;

/**
 * What dls:privacy:export and dls:privacy:erase share (#1424).
 */
trait WorksWithPrivacy
{
    /**
     * A member by ID, e-mail address or account name, deleted ones included,
     * as the admin panel's privacy screen finds them.
     */
    protected function findSubject(string $identifier): ?Member
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        $query = Member::query()->withTrashed();
        if (ctype_digit($identifier)) {
            return $query->find((int) $identifier);
        }

        return $query->where('email', $identifier)->orWhere('account_name', $identifier)->first();
    }

    /**
     * The super admin named by --as, or null after printing why not.
     */
    protected function resolveSuperAdmin(): ?Member
    {
        $identifier = trim((string) $this->option('as'));
        if ($identifier === '') {
            $this->error(__('admin/command/privacy.actor_required'));

            return null;
        }

        $member = $this->findSubject($identifier);
        if (! $member instanceof Member || $member->trashed() || $member->getAttribute('status') !== MemberStatus::Active) {
            $this->error(__('admin/command/privacy.actor_not_found', ['identifier' => $identifier]));

            return null;
        }

        if ($member->getAttribute('role') !== MemberRole::SUPER_ADMIN) {
            $this->error(__('admin/command/privacy.super_admin_only'));

            return null;
        }

        return $member;
    }

    /**
     * The site the --scope option names: the current site, or null for the
     * whole network. False after printing a bad scope.
     */
    protected function scopeSiteId(): int|false|null
    {
        return match ((string) $this->option('scope')) {
            'site' => app(SiteContextInterface::class)->currentSiteId(),
            'network' => null,
            default => $this->badScope(),
        };
    }

    private function badScope(): false
    {
        $this->error(__('admin/command/privacy.invalid_scope', ['scope' => (string) $this->option('scope')]));

        return false;
    }
}
