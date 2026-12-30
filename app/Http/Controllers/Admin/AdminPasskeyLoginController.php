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

namespace App\Http\Controllers\Admin;

use App\Enums\LoginIdentifierMode;
use App\Helpers\TwoFaHelper;
use App\Models\Member;
use App\Services\TwoFa\TwoFaPasskeyService;
use App\Services\TwoFa\TwoFaStatusService;
use App\Traits\PasskeyLoginTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Passkey login controller
 *
 * Login processing using passkey authentication with WebAuthn
 */
class AdminPasskeyLoginController extends AdminController
{
    use PasskeyLoginTrait {
        getChallenge as traitGetChallenge;
        verify as traitVerify;
    }

    /**
     * Requests a minute that one IP may make to the passkey login,
     * challenge and verify together.
     */
    private const RATE_LIMIT_PER_MINUTE = 20;

    public function __construct(TwoFaPasskeyService $passkeyService)
    {
        parent::__construct();
        $this->passkeyService = $passkeyService;
    }

    /**
     * Get passkey authentication challenge (override)
     *
     * Add mail server settings check
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getChallenge(Request $request)
    {
        $throttled = $this->passkeyRateLimitRefusal($request);
        if ($throttled !== null) {
            return $throttled;
        }

        // Mail server settings check
        $twoFaHelper = app(TwoFaHelper::class);
        if (! $twoFaHelper->isMailConfigured()) {
            return response()->json([
                'success' => false,
                'error' => __($this->getTranslationPrefix().'.two_fa_disabled'),
            ], 422);
        }

        // Call trait method
        return $this->traitGetChallenge($request);
    }

    /**
     * Verify the passkey assertion and log in (override)
     *
     * Add the rate limit shared with the challenge
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function verify(Request $request)
    {
        $throttled = $this->passkeyRateLimitRefusal($request);
        if ($throttled !== null) {
            return $throttled;
        }

        return $this->traitVerify($request);
    }

    /**
     * Refuse the request once this IP has used up its passkey login budget,
     * and count it otherwise.
     *
     * A refused challenge already counts towards the account and IP lockout;
     * this caps the requests themselves, including challenges for eligible
     * members and failed assertions, which the lockout never sees. The limit
     * is checked here rather than by `throttle` middleware so the refusal
     * keeps the JSON shape the login form reads, in the site's language.
     */
    private function passkeyRateLimitRefusal(Request $request): ?JsonResponse
    {
        $key = 'admin-passkey-login|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::RATE_LIMIT_PER_MINUTE)) {
            $seconds = RateLimiter::availableIn($key);

            return response()->json([
                'success' => false,
                'error' => __('auth.throttle', ['seconds' => $seconds]),
            ], 429, ['Retry-After' => (string) $seconds]);
        }

        RateLimiter::hit($key, 60);

        return null;
    }

    /**
     * Get user model class name
     */
    protected function getUserModelClass(): string
    {
        return Member::class;
    }

    /**
     * Get settings model class name
     */
    protected function getSettingModelClass(): string
    {
        return \App\Models\SecuritySetting::class;
    }

    /**
     * Get authentication guard name
     */
    protected function getGuardName(): string
    {
        return 'member';
    }

    /**
     * Get dashboard route name
     */
    protected function getDashboardRoute(): string
    {
        return 'admin.dashboard';
    }

    /**
     * Get session key prefix
     */
    protected function getSessionPrefix(): string
    {
        return 'login';
    }

    /**
     * Get login notification service class name
     */
    /**
     * Refuse a challenge while the admin login's lockout is in force, with
     * the same messages the password form shows.
     */
    protected function passkeyChallengeLockoutRefusal(Request $request, string $login): ?\Illuminate\Http\JsonResponse
    {
        $lockoutService = app(\App\Services\AdminLoginLockoutService::class);

        if ($lockoutService->isLockedOut($login)) {
            return response()->json([
                'success' => false,
                'error' => __('auth.lockout', [
                    'minutes' => $lockoutService->getLockoutRemainingMinutes($login),
                ]),
            ], 422);
        }

        if ($lockoutService->isIpLockedOut((string) $request->ip())) {
            return response()->json([
                'success' => false,
                'error' => __('auth.ip_lockout'),
            ], 422);
        }

        return null;
    }

    /**
     * Count a refused challenge towards the admin login's lockout.
     *
     * The attempt row carries a coarse reason because the lockout screen
     * reads it; the specific account state goes to the audit log.
     */
    protected function recordRefusedPasskeyChallenge(Request $request, string $login): void
    {
        app(\App\Services\AdminLoginLockoutService::class)->handleFailedLogin(
            $request,
            $login,
            \App\Models\MemberLoginAttempt::FAILURE_UNKNOWN
        );
    }

    protected function getLoginNotificationServiceClass(): string
    {
        return \App\Services\AdminLoginNotificationService::class;
    }

    /**
     * Get translation prefix
     */
    protected function getTranslationPrefix(): string
    {
        return 'auth';
    }

    /**
     * Get login identifier mode
     */
    protected function getLoginIdentifierMode(): LoginIdentifierMode
    {
        $value = (int) \App\Models\SecuritySetting::getValue('login_identifier_mode', LoginIdentifierMode::EmailOrAccountName->value);

        return LoginIdentifierMode::tryFrom($value) ?? LoginIdentifierMode::EmailOrAccountName;
    }

    /**
     * Whether login with email address is supported
     */
    protected function supportsEmailLogin(): bool
    {
        return $this->getLoginIdentifierMode()->supportsEmail();
    }

    /**
     * Whether login with account name is supported
     */
    protected function supportsAccountNameLogin(): bool
    {
        return $this->getLoginIdentifierMode()->supportsAccountName();
    }

    /**
     * A member may log in with a passkey only while the account is active and
     * passkeys are enabled for them (the global passkey mode or, when that
     * follows the profile, the member's own setting).
     */
    protected function isPasskeyLoginAllowed(\Illuminate\Contracts\Auth\Authenticatable $user): bool
    {
        return $user instanceof Member
            && $user->canAuthenticate()
            && app(TwoFaStatusService::class)->isPasskeyEnabled($user);
    }
}
