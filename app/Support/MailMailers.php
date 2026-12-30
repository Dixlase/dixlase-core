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

namespace App\Support;

/**
 * The mailers the mail settings can save
 *
 * The mail settings screen and the installer's mail step offer these, and
 * every request that takes a `mail_mailer` validates against them. Other
 * Laravel transports (SES, Mailgun, Postmark, failover) need settings the
 * form does not have, and the connection test speaks SMTP only, so they are
 * left out rather than offered and refused.
 *
 * @internal For Core use only. Do not reference from plugins/themes
 */
final class MailMailers
{
    /** @var list<string> */
    public const KEYS = ['smtp', 'sendmail', 'log'];

    /**
     * The select options, in display order, labelled in the current locale
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::KEYS as $key) {
            $options[$key] = (string) __("mail-server/config.mailers.{$key}");
        }

        return $options;
    }
}
