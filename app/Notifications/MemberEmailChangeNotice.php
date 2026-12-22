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

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the address being replaced that a member's e-mail address changes (#1145).
 *
 * The new address is not in the message: the old mailbox may be in someone
 * else's hands by then, and the owner does not need it to act.
 */
class MemberEmailChangeNotice extends Notification
{
    use Queueable;

    /**
     * @param  bool  $pending  true while the change waits for the new address to be confirmed
     */
    public function __construct(
        public readonly string $name,
        public readonly bool $pending,
        public readonly string $datetime,
        public readonly ?string $ip,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $state = $this->pending ? 'pending' : 'applied';
        $message = (new MailMessage())
            ->subject('['.config('app.name').'] '.__('mail.email-change-notice.subject'))
            ->greeting(__('mail.email-change-notice.greeting', ['name' => $this->name]))
            ->line(__('mail.email-change-notice.message_'.$state))
            ->line(__('mail.email-change-notice.datetime').' '.$this->datetime);

        if ($this->ip !== null) {
            $message->line(__('mail.email-change-notice.ip_address').' '.$this->ip);
        }

        return $message
            ->line(__('mail.email-change-notice.expected'))
            ->line(__('mail.email-change-notice.unexpected_'.$state))
            ->salutation(__('mail.email-change-notice.regards')."\n\n".config('app.name'));
    }
}
