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

/*
This file is part of Dixlase.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published by
the Free Software Foundation, version 3 of the License.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU Affero General Public License for more details.

You should have received a copy of the GNU Affero General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.
*/

namespace App\Captcha;

use App\Contracts\Theme\SiteAppearanceProviderInterface;
use App\Helpers\CaptchaHelper;
use App\Services\CaptchaFailoverService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;

class TurnstileCaptchaDriver implements CaptchaDriver, ExpectsAction
{
    use \App\Captcha\Concerns\ChecksCaptchaHostname;

    /**
     * Longest action name Turnstile accepts.
     */
    private const MAX_ACTION_LENGTH = 32;

    /**
     * Whitelist of `data-theme` values Cloudflare Turnstile accepts.
     * Anything outside this set falls back to the safe default `auto`.
     */
    private const ALLOWED_THEMES = ['auto', 'light', 'dark'];

    private string $siteKey;

    private string $secretKey;

    private string $theme;

    /**
     * The action the token must have been issued for, set through
     * withExpectedAction(). Null when the caller does not name one, and the
     * action check is then skipped.
     */
    private ?string $expectedAction = null;

    public function __construct(array $config = [])
    {
        $this->siteKey = $config['site_key'] ?? CaptchaHelper::getSiteKey();
        $this->secretKey = $config['secret_key'] ?? CaptchaHelper::getSecretKey();
        $this->theme = self::resolveTheme($config);
    }

    /**
     * Four-tier resolution for the widget's `data-theme` attribute:
     *
     *   1. Explicit operator override via constructor `$config['theme']`
     *      or the `captcha.drivers.turnstile.theme` config key (sourced
     *      from `TURNSTILE_THEME` in `.env`). Wins when set.
     *   2. Admin auth pages (admin URL prefix + no member logged in) —
     *      forced to `auto`. The pre-login layout
     *      (`layouts/auth.blade.php`) only consults the visitor's
     *      `prefers-color-scheme`, so any theme-driven answer from the
     *      provider would render a widget that mismatches its own
     *      page. The member's personal appearance is also not yet
     *      knowable here.
     *   3. The active theme's
     *      {@see \App\Contracts\Theme\SiteAppearanceProviderInterface}
     *      binding. Lets the widget track an in-theme light/dark/auto
     *      setting automatically without an operator-level env var.
     *   4. `auto` — Turnstile then follows the visitor's OS
     *      `prefers-color-scheme` preference.
     *
     * The provider lookup is wrapped in a try/catch so a buggy or
     * partially-installed theme can never bring down captcha rendering
     * on the front end; on any failure we fall through to the safe
     * `auto` default.
     */
    private static function resolveTheme(array $config): string
    {
        // 1. Explicit override — string or null. Empty strings count
        //    as "unset" so an accidentally-blank .env entry does not
        //    short-circuit the provider lookup.
        $explicit = $config['theme'] ?? config('captcha.drivers.turnstile.theme');
        if (is_string($explicit) && trim($explicit) !== '') {
            return self::normalizeTheme($explicit);
        }

        // 2. Admin auth context follows the visitor's OS.
        if (self::isAdminAuthContext()) {
            return 'auto';
        }

        // 3. Active theme's appearance provider, if one is bound.
        if (app()->bound(SiteAppearanceProviderInterface::class)) {
            try {
                return self::normalizeTheme(
                    app(SiteAppearanceProviderInterface::class)->getAppearanceMode(),
                );
            } catch (\Throwable) {
                // Fall through to `auto` — never let theme bugs leak
                // out as a 500 on the public form.
            }
        }

        // 4. Safe default.
        return 'auto';
    }

    /**
     * Whether the current request is rendered under the admin URL prefix
     * without an authenticated member.
     *
     * Used to short-circuit `resolveTheme()` to `auto` on the admin
     * login / 2FA / password-reset pages, which all extend
     * `layouts/auth.blade.php` and follow the visitor's OS preference
     * via `prefers-color-scheme` only — no theme/profile signal is
     * available pre-login.
     *
     * Wrapped in a defensive try/catch because this runs during
     * captcha rendering, which must never trip a 500: `request()` is
     * unbound in CLI contexts, `AdminHelper::getAdminUrl()` reads from
     * `site_settings` which may be unavailable during install, and the
     * member guard can throw on a misconfigured auth provider. Any
     * failure here returns `false`, falling back to the provider tier.
     */
    private static function isAdminAuthContext(): bool
    {
        try {
            if (! app()->bound('request')) {
                return false;
            }

            $request = app('request');
            $adminUrl = \App\Helpers\AdminHelper::getAdminUrl();
            if (! is_string($adminUrl) || $adminUrl === '') {
                return false;
            }

            $onAdminPath = $request->is($adminUrl) || $request->is($adminUrl.'/*');
            if (! $onAdminPath) {
                return false;
            }

            return ! auth('member')->check();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Coerce arbitrary input to one of `auto` / `light` / `dark`, falling
     * back to `auto` for anything else. Keeps the rendered widget from
     * emitting an invalid `data-theme` attribute when an operator typos
     * `TURNSTILE_THEME` in `.env`, or when a theme provider returns
     * something outside the accepted set.
     */
    private static function normalizeTheme(mixed $value): string
    {
        if (! is_string($value)) {
            return 'auto';
        }

        $value = strtolower(trim($value));

        return in_array($value, self::ALLOWED_THEMES, true) ? $value : 'auto';
    }

    public function withExpectedAction(string $action): static
    {
        // Bound as a singleton: never mutate the shared instance.
        $copy = clone $this;
        $copy->expectedAction = self::sanitizeAction($action);

        return $copy;
    }

    /**
     * Return an action name Turnstile accepts: letters, digits, `_` and `-`,
     * at most 32 characters. The widget and the verification derive it the
     * same way, so a form key such as `dixlase-inquiry.inquiry_contact`
     * matches on both sides.
     */
    public static function sanitizeAction(string $action): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9_-]/', '_', $action) ?? '';
        $sanitized = preg_replace('/_+/', '_', $sanitized) ?? '';
        $sanitized = substr(trim($sanitized, '_'), 0, self::MAX_ACTION_LENGTH);

        return $sanitized !== '' ? $sanitized : 'submit';
    }

    public function verify(Request $request): CaptchaResult
    {
        try {
            // Try Turnstile token with multiple key names
            $token = $request->input('cf-turnstile-response')
                  ?? $request->input('turnstile-response')
                  ?? $request->input('g-recaptcha-response');
            $remoteIp = $request->ip();

            if (empty($token)) {
                return new CaptchaResult(false, null, null, ['CAPTCHA token is missing']);
            }

            $timeout = config('security.external_services.captcha_timeout', 10);

            $response = Http::timeout($timeout)
                ->asForm()
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $this->secretKey,
                    'response' => $token,
                    'remoteip' => $remoteIp,
                ]);

            if (! $response->successful()) {
                Log::error('Turnstile API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return new CaptchaResult(false, null, null, ['API request failed']);
            }

            $data = $response->json();

            if (! isset($data['success'])) {
                Log::error('Invalid Turnstile API response format', ['response' => $data]);

                return new CaptchaResult(false, null, null, ['Invalid API response format']);
            }

            if ($data['success']) {
                // Record success
                CaptchaFailoverService::recordSuccess('turnstile');

                $action = $data['action'] ?? null;

                // A token issued for another form, replayed here
                if ($this->expectedAction !== null && $action !== $this->expectedAction) {
                    Log::warning('Turnstile action mismatch', [
                        'expected' => $this->expectedAction,
                        'actual' => $action,
                        'ip' => $remoteIp,
                    ]);

                    return new CaptchaResult(
                        false,
                        null,
                        is_string($action) ? $action : null,
                        [$this->getErrorMessage([])],
                        ['invalid_reason' => 'action_mismatch', 'expected_action' => $this->expectedAction]
                    );
                }

                // A token solved on another site
                if ($this->hostnameMismatch($request, $data['hostname'] ?? null)) {
                    Log::warning('Turnstile hostname mismatch', [
                        'hostname' => $data['hostname'] ?? null,
                        'ip' => $remoteIp,
                    ]);

                    return new CaptchaResult(
                        false,
                        null,
                        null,
                        [$this->getErrorMessage([])],
                        ['invalid_reason' => 'hostname_mismatch']
                    );
                }

                return new CaptchaResult(true);
            }

            $errorCodes = $data['error-codes'] ?? [];
            $errorMessage = $this->getErrorMessage($errorCodes);

            Log::warning('Turnstile verification failed', [
                'error_codes' => $errorCodes,
                'error_message' => $errorMessage,
            ]);

            return new CaptchaResult(false, null, null, [$errorMessage]);
        } catch (\Exception $e) {
            Log::error('Turnstile verification exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Record failure (triggers automatic failover)
            CaptchaFailoverService::recordFailure('turnstile', $e->getMessage());

            // Get failure behavior from settings
            $onFailure = config('security.external_services.captcha_on_failure', 'fail_closed');

            if ($onFailure === 'fail_open') {
                Log::warning('Turnstile verification failed but fail_open is configured, allowing request');

                return new CaptchaResult(
                    true,
                    null,
                    null,
                    [],
                    ['bypass' => true, 'reason' => 'fail_open_on_error', 'exception' => $e->getMessage()]
                );
            }

            return new CaptchaResult(false, null, null, ['Verification failed due to system error']);
        }
    }

    public function getSiteKey(): string
    {
        return $this->siteKey;
    }

    public function getDriverName(): string
    {
        return 'turnstile';
    }

    public function renderWidget(array $attributes = []): string
    {
        if (! $this->isEnabled()) {
            return '';
        }

        $defaultAttributes = [
            'class' => 'cf-turnstile',
            'data-sitekey' => $this->siteKey,
            'data-theme' => $this->theme,
            'data-size' => 'normal',
        ];

        // The action goes to Turnstile as `data-action`, so the token carries
        // it and verify() can compare it (see withExpectedAction)
        if (isset($attributes['action'])) {
            $defaultAttributes['data-action'] = self::sanitizeAction((string) $attributes['action']);
            unset($attributes['action']);
        }

        $attributes = array_merge($defaultAttributes, $attributes);

        $attributeString = '';
        foreach ($attributes as $key => $value) {
            $attributeString .= sprintf(' %s="%s"', $key, htmlspecialchars($value));
        }

        // Get CSP nonce if available
        $nonce = '';
        if (function_exists('csp_nonce')) {
            $nonceValue = csp_nonce();
            $nonce = $nonceValue ? ' nonce="'.$nonceValue.'"' : '';
        }

        $scriptTag = '<script src="'.$this->getScriptUrl().'" async defer'.$nonce.'></script>';
        $widgetTag = sprintf('<div%s></div>', $attributeString);

        return $scriptTag."\n".$widgetTag;
    }

    public function getScriptUrl(): string
    {
        return 'https://challenges.cloudflare.com/turnstile/v0/api.js';
    }

    private function getErrorMessage(array $errorCodes): string
    {
        // The messages live under the CAPTCHA settings dictionary
        // (lang/*/admin/settings/security/captcha.php); codes Cloudflare adds
        // later fall back to the generic entry instead of leaking a raw key.
        $unknown = __('admin/settings/security/captcha.turnstile_errors.unknown-error');

        if (empty($errorCodes)) {
            return $unknown;
        }

        $messages = [];
        foreach ($errorCodes as $code) {
            $translationKey = "admin/settings/security/captcha.turnstile_errors.{$code}";
            $messages[] = Lang::has($translationKey) ? __($translationKey) : $unknown;
        }

        return implode(', ', array_unique($messages));
    }

    public function renderScript(): string
    {
        if (! $this->isEnabled()) {
            return '';
        }

        return '<script src="'.$this->getScriptUrl().'" async defer></script>';
    }

    public function rules(): array
    {
        return [
            'cf-turnstile-response' => 'required|string',
        ];
    }

    public function isEnabled(): bool
    {
        $captchaDriver = CaptchaHelper::getDriver();

        return CaptchaHelper::isEnabled() &&
               $captchaDriver === 'turnstile';
    }

    /**
     * Cloudflare Turnstile loads its widget script and iframe from
     * challenges.cloudflare.com and posts verification requests to the same
     * origin.
     */
    public function cspDirectives(): array
    {
        return [
            'script-src' => ['https://challenges.cloudflare.com'],
            'frame-src' => ['https://challenges.cloudflare.com'],
            'connect-src' => ['https://challenges.cloudflare.com'],
        ];
    }
}
