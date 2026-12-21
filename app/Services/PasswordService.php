<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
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

namespace App\Services;

use App\Models\Member;
use App\Models\SecuritySetting;
use App\Rules\NotPwnedPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Password Service
 *
 * Provides comprehensive password functionality:
 * - Hashing and verification
 * - Validation rule construction
 * - Password reset related features
 *
 * Can be used for both member management and user management
 */
class PasswordService
{
    // =================================================================
    // Hashing and verification related
    // =================================================================

    /**
     * Hash password (directly hash string)
     *
     * @param  string  $password  Plain text password
     * @return string Hashed password
     */
    public static function hash(string $password): string
    {
        return Hash::make($password);
    }

    /**
     * Hash password (process password field in array)
     *
     * If password is empty, remove it from the array.
     * If password exists, hash it.
     *
     * @param  array  &$data  Array containing password fields (passed by reference)
     * @param  string  $field  Password field name (default: 'password')
     */
    public static function hashPasswordIfPresent(array &$data, string $field = 'password'): void
    {
        if (! empty($data[$field])) {
            $data[$field] = Hash::make($data[$field]);
        } else {
            unset($data[$field]);
        }
    }

    /**
     * Verify password
     *
     * @param  string  $password  Plain text password
     * @param  string  $hashedPassword  Hashed password
     */
    public static function verify(string $password, string $hashedPassword): bool
    {
        return Hash::check($password, $hashedPassword);
    }

    /**
     * Check if password needs rehashing
     *
     * @param  string  $hashedPassword  Hashed password
     */
    public static function needsRehash(string $hashedPassword): bool
    {
        return Hash::needsRehash($hashedPassword);
    }

    /**
     * Replace the password of an account that is being taken back
     *
     * @param  object  $user  User or member model
     * @param  string  $newPassword  Plain text password
     */
    public static function replacePassword(object $user, string $newPassword): void
    {
        $attributes = [
            'password' => Hash::make($newPassword),
            'remember_token' => Str::random(60),
        ];

        // An address change that was never confirmed is dropped: whoever
        // resets the password proves control of the current address, not of
        // the pending one.
        if ($user instanceof Member && $user->getAttribute('pending_email') !== null) {
            $attributes['pending_email'] = null;
        }

        $user->forceFill($attributes)->save();

        // A reset is how an account is taken back, so every existing session
        // ends with it. Rotating remember_token alone left those sessions
        // signed in.
        $isMember = $user instanceof Member;
        $sessionTable = $isMember ? 'members_sessions' : 'users_sessions';
        $idColumn = $isMember ? 'member_id' : 'user_id';
        if (DB::getSchemaBuilder()->hasTable($sessionTable)) {
            DB::table($sessionTable)->where($idColumn, $user->getKey())->delete();
        }
    }

    // =================================================================
    // Validation related
    // =================================================================

    /**
     * Build password validation rules
     *
     * Compromised password check is automatically retrieved from security settings
     *
     * @param  int  $minLength  Minimum character count
     * @param  bool  $requireUppercase  Whether to require uppercase letters
     * @param  bool  $requireLowercase  Whether to require lowercase letters
     * @param  bool  $requireNumber  Whether to require numbers
     * @param  bool  $requireSymbol  Whether to require symbols
     * @param  bool  $isRequired  Whether to require password input
     * @return array Validation rules array
     */
    public static function buildPasswordRules(
        int $minLength,
        bool $requireUppercase,
        bool $requireLowercase,
        bool $requireNumber,
        bool $requireSymbol,
        bool $isRequired = true
    ): array {
        $rules = $isRequired ? ['required'] : ['nullable'];

        // Use Laravel's password rule builder
        $passwordRule = Password::min($minLength);

        // Use mixedCase if both uppercase and lowercase are required
        if ($requireUppercase && $requireLowercase) {
            $passwordRule->mixedCase();
        } elseif ($requireUppercase) {
            $passwordRule->letters()->uncompromised();
        } elseif ($requireLowercase) {
            $passwordRule->letters();
        }

        if ($requireNumber) {
            $passwordRule->numbers();
        }

        if ($requireSymbol) {
            $passwordRule->symbols();
        }

        $rules[] = $passwordRule;
        $rules[] = 'confirmed';

        // Compromised password check (automatically retrieved from security settings)
        $checkPwned = filter_var(
            SecuritySetting::get('pwned_password_check_enabled', false),
            FILTER_VALIDATE_BOOLEAN
        );

        if ($checkPwned) {
            $rules[] = new NotPwnedPassword();
        }

        return $rules;
    }

    /**
     * Build the password rules a member has to meet, from the security settings
     *
     * @return array Validation rules array
     */
    public static function memberPasswordRules(): array
    {
        return self::buildPasswordRules(
            (int) SecuritySetting::getValue('password_min_length', 8),
            (bool) SecuritySetting::getValue('password_require_uppercase', true),
            (bool) SecuritySetting::getValue('password_require_lowercase', true),
            (bool) SecuritySetting::getValue('password_require_number', true),
            (bool) SecuritySetting::getValue('password_require_symbol', false),
        );
    }

    /**
     * Generate password requirements description
     *
     * @param  int  $minLength  Minimum character count
     * @param  bool  $requireUppercase  Whether to require mixed case
     * @param  bool  $requireNumber  Whether to require numbers
     * @param  bool  $requireSymbol  Whether to require symbols
     * @param  string  $locale  Locale ('ja' or 'en')
     * @return string Password requirements description
     */
    public static function getPasswordRequirementsDescription(
        int $minLength,
        bool $requireUppercase,
        bool $requireNumber,
        bool $requireSymbol,
        string $locale = 'ja'
    ): string {
        $descriptions = [];

        $descriptions[] = __('validation.password_requirements.min_length', ['length' => $minLength]);

        if ($requireUppercase) {
            $descriptions[] = __('validation.password_requirements.mixed_case');
        }

        if ($requireNumber) {
            $descriptions[] = __('validation.password_requirements.numbers');
        }

        if ($requireSymbol) {
            $descriptions[] = __('validation.password_requirements.symbols');
        }

        return implode($locale === 'ja' ? '、' : ', ', $descriptions);
    }

    /**
     * Check if password reset is available
     *
     * @param  callable  $settingGetter  Callback function for retrieving settings
     */
    public static function isPasswordResetAvailable(callable $settingGetter): bool
    {
        $passwordResetEnabled = (bool) $settingGetter('password_reset_enabled', true);

        return $passwordResetEnabled && MailServerValidatorService::canSendMail();
    }

    /**
     * Return 404 error if password reset is unavailable
     *
     * @param  callable  $settingGetter  Callback function for retrieving settings
     */
    public static function abortIfPasswordResetUnavailable(callable $settingGetter): void
    {
        if (! self::isPasswordResetAvailable($settingGetter)) {
            abort(404);
        }
    }

    /**
     * Get validation rules for password reset
     *
     * Compromised password check is automatically retrieved from security settings
     *
     * @param  int  $minLength  Minimum character count
     * @param  bool  $requireUppercase  Whether to require mixed case
     * @param  bool  $requireNumber  Whether to require numbers
     * @param  bool  $requireSymbol  Whether to require symbols
     */
    public static function getPasswordResetValidationRules(
        int $minLength,
        bool $requireUppercase,
        bool $requireNumber,
        bool $requireSymbol
    ): array {
        return [
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => self::buildPasswordRules(
                $minLength,
                $requireUppercase,
                true, // requireLowercase - always required
                $requireNumber,
                $requireSymbol,
                true // isRequired
            ),
        ];
    }

    /**
     * Get validation rules for sending password reset link
     */
    public static function getPasswordResetLinkValidationRules(): array
    {
        return [
            'email' => ['required', 'email'],
        ];
    }
}
