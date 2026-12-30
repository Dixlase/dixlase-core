<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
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

namespace App\Services\Mail;

use Illuminate\Contracts\Session\Session;

/**
 * Tells whether the mail tests of this session passed with given settings.
 *
 * The admin screen tests the values in the form before they are saved. The
 * results count for those values only, so saving other values has to discard
 * them. The settings are kept as a keyed hash, because they hold the SMTP
 * password.
 */
class TestedMailSettings
{
    public const RESULTS_KEY = 'mail_test_results';

    public const FINGERPRINT_KEY = 'mail_tested_settings';

    private const FIELDS = [
        'mail_mailer',
        'mail_host',
        'mail_port',
        'mail_username',
        'mail_password',
        'mail_encryption',
        'mail_from_address',
    ];

    public function __construct(private readonly Session $session) {}

    /**
     * Record that a test mail was sent with these settings.
     *
     * The send test uses every field, the sender address included, which the
     * connection test does not. A receipt confirmed for other settings no
     * longer counts.
     *
     * @param  array<string, mixed>  $settings
     */
    public function rememberSent(array $settings): void
    {
        $fingerprint = $this->fingerprint($settings);

        if ($this->session->get(self::FINGERPRINT_KEY) !== $fingerprint) {
            $this->session->forget([
                self::RESULTS_KEY.'.mail_receive_tested',
                self::RESULTS_KEY.'.mail_receive_test_date',
            ]);
        }

        $this->session->put(self::FINGERPRINT_KEY, $fingerprint);
    }

    /**
     * Whether all three tests passed with exactly these settings.
     *
     * @param  array<string, mixed>  $settings
     */
    public function allPassedWith(array $settings): bool
    {
        $results = $this->session->get(self::RESULTS_KEY, []);
        $fingerprint = $this->session->get(self::FINGERPRINT_KEY);

        return is_array($results)
            && ! empty($results['mail_connection_tested'])
            && ! empty($results['mail_send_tested'])
            && ! empty($results['mail_receive_tested'])
            && is_string($fingerprint)
            && hash_equals($fingerprint, $this->fingerprint($settings));
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function fingerprint(array $settings): string
    {
        $values = [];
        foreach (self::FIELDS as $field) {
            // The port arrives as a string or an integer, an empty field as '' or null.
            $values[] = (string) ($settings[$field] ?? '');
        }

        return hash_hmac('sha256', (string) json_encode($values), (string) config('app.key'));
    }
}
