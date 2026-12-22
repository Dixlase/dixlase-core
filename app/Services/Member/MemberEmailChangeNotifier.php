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

namespace App\Services\Member;

use App\Enums\Locale;
use App\Models\Member;
use App\Notifications\MemberEmailChangeNotice;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Tell the previous address that a member's e-mail address changes (#1145).
 */
final class MemberEmailChangeNotifier
{
    /**
     * Sent after the response, and tried even where the mail server has not
     * been tested: that is where a change applies at once, so the notice is
     * the only sign of it. A mail server that does not answer must not hold
     * up or fail the save, so a failure is only logged.
     */
    public static function notify(Member $member, string $previousEmail, bool $pending): void
    {
        $locale = $member->getAttribute('locale');
        $notice = (new MemberEmailChangeNotice(
            name: (string) ($member->getAttribute('display_name') ?: $member->getAttribute('account_name')),
            pending: $pending,
            datetime: now()->format('Y-m-d H:i:s T'),
            ip: request()->ip(),
        ))->locale($locale instanceof Locale ? $locale->value : app()->getLocale());

        $memberId = $member->getKey();

        defer(static function () use ($notice, $previousEmail, $memberId): void {
            try {
                Notification::route('mail', $previousEmail)->notify($notice);
            } catch (\Throwable $e) {
                Log::error('Failed to notify the previous e-mail address', [
                    'member_id' => $memberId,
                    'error' => $e->getMessage(),
                ]);
            }
        })->always();
    }
}
