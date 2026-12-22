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

namespace App\Settings;

use App\Enums\CspBlocklistAction;
use App\Enums\CspMode;
use App\Enums\LogLevel;

/**
 * The recommended security values, defined once.
 *
 * A fresh install starts in simple mode, so what the installer seeds and
 * what simple mode writes when it is saved must be the same set. The
 * seeder, AdminModeAutoConfigService, the SecuritySettingDefinitions
 * defaults and the readers' fallbacks all take their values from here.
 *
 * Values are the strings stored in the settings table.
 */
final class RecommendedSecuritySettings
{
    /**
     * Recommended values, grouped by the admin menu that edits them.
     *
     * @return array<string, array<string, string>> menu key => [setting key => value]
     */
    public static function byMenu(): array
    {
        return [
            'settings.security.password' => [
                'password_min_length' => '8',
                'password_require_uppercase' => '1',
                'password_require_number' => '1',
                'password_require_symbol' => '1',
                // Simple mode hides the password menu, so a site left with
                // reset disabled would have no screen to turn it back on.
                'password_reset_enabled' => '1',
                'pwned_password_check_enabled' => '1',
            ],
            'settings.security.login' => [
                'login_attempt_limit_enabled' => '1',
                'login_attempt_max_attempts' => '5',
                'login_attempt_max_attempts_ip' => '10',
                'login_attempt_time_window' => '15',
                'login_attempt_lockout_duration' => '30',
                'login_attempt_lockout_notification_enabled' => '1',
            ],
            'settings.security.two-fa' => [
                'two_fa_passkey_max_devices' => '3',
                'two_fa_expire_minutes' => '5',
                'two_fa_resend_interval_seconds' => '60',
                'two_fa_max_attempts' => '5',
                'two_fa_attempt_window' => '15',
                'two_fa_lockout_duration' => '30',
                'two_fa_lockout_notification_enabled' => '1',
                'two_fa_recovery_codes_count' => '10',
                // Hours.
                'two_fa_recovery_code_regenerate_interval' => '24',
            ],
            'settings.security.notifications' => [
                'notification_enabled' => '1',
                'notification_log_levels' => implode(',', LogLevel::getDefaultNotificationLevels()),
            ],
            'settings.security.csp' => [
                'csp_enabled' => '1',
                'csp_mode' => (string) CspMode::Standard->value,
                'csp_log_violations' => '1',
                'csp_exclude_dev_tools' => '1',
                'csp_blocklist_check_enabled' => '1',
                // Warn only, so a legitimate script is never blocked.
                'csp_blocklist_action' => (string) CspBlocklistAction::Warn->value,
                'csp_blocklist_enabled_categories' => 'tracking,malware,phishing,cryptominer',
            ],
            'settings.security.extensions' => [
                'extension_audit_max_age_days' => '30',
            ],
        ];
    }

    /**
     * Every recommended value, keyed by setting.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array_merge(...array_values(self::byMenu()));
    }

    /**
     * The recommended value of one setting.
     *
     * @throws \InvalidArgumentException when the key has no recommended value
     */
    public static function value(string $key): string
    {
        $all = self::all();

        if (! array_key_exists($key, $all)) {
            throw new \InvalidArgumentException("No recommended value for security setting [{$key}].");
        }

        return $all[$key];
    }

    /**
     * The recommended value of one setting, cast for a reader.
     */
    public static function int(string $key): int
    {
        return (int) self::value($key);
    }

    public static function bool(string $key): bool
    {
        return self::value($key) === '1';
    }
}
