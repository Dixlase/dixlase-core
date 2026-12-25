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
     * A larger stored value is at least as strong as the recommended one.
     */
    public const STRONGER_HIGHER = 'higher';

    /**
     * A smaller stored value (of at least 1) is at least as strong.
     */
    public const STRONGER_LOWER = 'lower';

    /**
     * No direction is stronger: simple mode always writes the recommended value.
     */
    public const EXACT = 'exact';

    /**
     * Which direction makes each setting stronger.
     *
     * Simple mode treats a recommended value as a floor: it raises a weaker
     * stored value and keeps one that is as strong or stronger, so a site
     * hardened in advanced mode is not weakened when it is handed over in
     * simple mode. On/off switches count as higher (1 is on), and so do
     * csp_mode (Development < Standard < Strict) and csp_blocklist_action
     * (Warn < Block).
     *
     * @return array<string, string> setting key => self::STRONGER_* or self::EXACT
     */
    public static function directions(): array
    {
        return [
            'password_min_length' => self::STRONGER_HIGHER,
            'password_require_uppercase' => self::STRONGER_HIGHER,
            'password_require_number' => self::STRONGER_HIGHER,
            'password_require_symbol' => self::STRONGER_HIGHER,
            // Not a hardening switch: it keeps password reset reachable.
            'password_reset_enabled' => self::EXACT,
            'pwned_password_check_enabled' => self::STRONGER_HIGHER,

            'login_attempt_limit_enabled' => self::STRONGER_HIGHER,
            'login_attempt_max_attempts' => self::STRONGER_LOWER,
            'login_attempt_max_attempts_ip' => self::STRONGER_LOWER,
            'login_attempt_time_window' => self::STRONGER_HIGHER,
            'login_attempt_lockout_duration' => self::STRONGER_HIGHER,
            'login_attempt_lockout_notification_enabled' => self::STRONGER_HIGHER,

            'two_fa_passkey_max_devices' => self::EXACT,
            'two_fa_expire_minutes' => self::STRONGER_LOWER,
            'two_fa_resend_interval_seconds' => self::STRONGER_HIGHER,
            'two_fa_max_attempts' => self::STRONGER_LOWER,
            'two_fa_attempt_window' => self::STRONGER_HIGHER,
            'two_fa_lockout_duration' => self::STRONGER_HIGHER,
            'two_fa_lockout_notification_enabled' => self::STRONGER_HIGHER,
            'two_fa_recovery_codes_count' => self::EXACT,
            'two_fa_recovery_code_regenerate_interval' => self::EXACT,

            'notification_enabled' => self::STRONGER_HIGHER,
            'notification_log_levels' => self::EXACT,

            'csp_enabled' => self::STRONGER_HIGHER,
            'csp_mode' => self::STRONGER_HIGHER,
            'csp_log_violations' => self::STRONGER_HIGHER,
            'csp_exclude_dev_tools' => self::EXACT,
            'csp_blocklist_check_enabled' => self::STRONGER_HIGHER,
            'csp_blocklist_action' => self::STRONGER_HIGHER,
            'csp_blocklist_enabled_categories' => self::EXACT,

            'extension_audit_max_age_days' => self::STRONGER_LOWER,
        ];
    }

    /**
     * The value simple mode stores for one setting, given what is stored now.
     *
     * Returns the stored value when it is at least as strong as the
     * recommended one, and the recommended value otherwise (including when
     * nothing, or something that is not a number, is stored).
     *
     * @throws \InvalidArgumentException when the key has no recommended value
     */
    public static function raise(string $key, mixed $current): string
    {
        $recommended = self::value($key);
        $direction = self::directions()[$key] ?? self::EXACT;

        if ($direction === self::EXACT || ! is_numeric($current)) {
            return $recommended;
        }

        $stored = (int) $current;

        $keep = match ($direction) {
            self::STRONGER_HIGHER => $stored >= (int) $recommended,
            self::STRONGER_LOWER => $stored >= 1 && $stored <= (int) $recommended,
            default => false,
        };

        return $keep ? (string) $stored : $recommended;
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
