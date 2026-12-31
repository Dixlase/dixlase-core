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

namespace App\Captcha;

use App\Helpers\CaptchaHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleRecaptchaV3Driver implements CaptchaDriver, ExpectsAction
{
    use \App\Captcha\Concerns\ChecksCaptchaHostname;
    use \App\Captcha\Concerns\SanitizesRecaptchaAction;

    protected array $config;

    /**
     * The action the token must have been issued for, set through
     * withExpectedAction(). Null when the caller does not name one, and the
     * action check is then skipped.
     */
    protected ?string $expectedAction = null;

    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'site_key' => CaptchaHelper::getSiteKey(),
            'secret_key' => CaptchaHelper::getSecretKey(),
            'min_score' => CaptchaHelper::getGoogleMinScore(),
            'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
        ], $config);
    }

    public function withExpectedAction(string $action): static
    {
        // Bound as a singleton: never mutate the shared instance.
        $copy = clone $this;
        $copy->expectedAction = $this->sanitizeAction($action);

        return $copy;
    }

    public function renderScript(): string
    {
        if (! $this->isEnabled()) {
            return '';
        }

        // Get CSP nonce if available
        $nonce = '';
        if (function_exists('csp_nonce')) {
            $nonceValue = csp_nonce();
            $nonce = $nonceValue ? ' nonce="'.$nonceValue.'"' : '';
        }

        $siteKey = $this->config['site_key'];

        return "<script src=\"https://www.google.com/recaptcha/api.js?render={$siteKey}\"{$nonce}></script>";
    }

    public function renderWidget(array $options = []): string
    {
        if (! $this->isEnabled()) {
            return '';
        }

        $siteKey = $this->config['site_key'];
        // Google rejects anything outside A-Za-z/_ in an action name, and
        // Dixlase derives it from a form key such as
        // `dixlase-inquiry.inquiry_contact`. See SanitizesRecaptchaAction.
        $action = $this->sanitizeAction((string) ($options['action'] ?? 'submit'));
        $scriptTag = $this->renderScript();

        // Get CSP nonce for inline script
        $nonce = '';
        if (function_exists('csp_nonce')) {
            $nonceValue = csp_nonce();
            $nonce = $nonceValue ? ' nonce="'.$nonceValue.'"' : '';
        }

        return $scriptTag."
            <input type=\"hidden\" id=\"g-recaptcha-response\" name=\"g-recaptcha-response\" value=\"\">
            <script{$nonce}>
                document.addEventListener('DOMContentLoaded', function() {
                    if (typeof grecaptcha !== 'undefined') {
                        grecaptcha.ready(function() {
                            grecaptcha.execute('$siteKey', {action: '$action'}).then(function(token) {
                                document.getElementById('g-recaptcha-response').value = token;
                            }).catch(function(error) {
                                console.error('reCAPTCHA v3 execute failed:', error);
                            });
                        });
                    } else {
                        console.error('reCAPTCHA v3 script not loaded properly');
                    }
                });
            </script>
        ";
    }

    public function verify(Request $request): CaptchaResult
    {
        if (! $this->isEnabled()) {
            return new CaptchaResult(true, null, null, [], ['bypass' => true]);
        }

        $response = $request->input('g-recaptcha-response');

        if (empty($response)) {
            Log::warning('GoogleRecaptchaV3Driver verify - No token provided');

            return new CaptchaResult(false, null, null, ['captcha' => 'reCAPTCHA response is required']);
        }

        try {
            $httpResponse = Http::asForm()->post($this->config['verify_url'], [
                'secret' => $this->config['secret_key'],
                'response' => $response,
                'remoteip' => $request->ip(),
            ]);

            $result = $httpResponse->json();

            if (! $result['success']) {
                Log::warning('GoogleRecaptchaV3Driver verification failed', [
                    'errors' => $result['error-codes'] ?? [],
                    'ip' => $request->ip(),
                ]);

                return new CaptchaResult(
                    false,
                    null,
                    null,
                    ['captcha' => 'reCAPTCHA verification failed'],
                    ['error_codes' => $result['error-codes'] ?? []]
                );
            }

            // A v3 key always returns a score; its absence on a successful
            // verification means the configured pair is a v2 key. Say so
            // instead of reporting a score of 0 as "too low".
            if (! isset($result['score'])) {
                Log::warning('GoogleRecaptchaV3Driver response has no score — the configured key pair is not a v3 key', [
                    'ip' => $request->ip(),
                ]);

                return new CaptchaResult(
                    false,
                    null,
                    $result['action'] ?? null,
                    ['captcha' => __('admin/settings/security/captcha.test_key_version_mismatch_v2_to_v3')],
                    ['invalid_reason' => 'key_type_mismatch']
                );
            }

            $score = $result['score'];
            $action = $result['action'] ?? null;

            // A token issued for another form, replayed here
            if ($this->expectedAction !== null && $action !== $this->expectedAction) {
                Log::warning('GoogleRecaptchaV3Driver action mismatch', [
                    'expected' => $this->expectedAction,
                    'actual' => $action,
                    'ip' => $request->ip(),
                ]);

                return new CaptchaResult(
                    false,
                    $score,
                    $action,
                    ['captcha' => 'reCAPTCHA verification failed'],
                    ['invalid_reason' => 'action_mismatch', 'expected_action' => $this->expectedAction]
                );
            }

            // A token solved on another site
            if ($this->hostnameMismatch($request, $result['hostname'] ?? null)) {
                Log::warning('GoogleRecaptchaV3Driver hostname mismatch', [
                    'hostname' => $result['hostname'] ?? null,
                    'ip' => $request->ip(),
                ]);

                return new CaptchaResult(
                    false,
                    $score,
                    $action,
                    ['captcha' => 'reCAPTCHA verification failed'],
                    ['invalid_reason' => 'hostname_mismatch']
                );
            }

            if ($result['success'] && $score >= $this->config['min_score']) {
                return new CaptchaResult(true, $score, $action, [], ['score' => $score]);
            }

            if ($score < $this->config['min_score']) {
                Log::warning('GoogleRecaptchaV3Driver score too low', [
                    'score' => $score,
                    'min_score' => $this->config['min_score'],
                    'action' => $action,
                    'ip' => $request->ip(),
                ]);

                return new CaptchaResult(
                    false,
                    $score,
                    $action,
                    ['captcha' => 'reCAPTCHA score too low'],
                    ['score' => $score, 'min_score' => $this->config['min_score']]
                );
            }

            return new CaptchaResult(true, $score, $action, [], ['score' => $score]);
        } catch (\Exception $e) {
            Log::error('GoogleRecaptchaV3Driver verification error', [
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return new CaptchaResult(
                false,
                null,
                null,
                ['captcha' => 'reCAPTCHA verification error'],
                ['exception' => $e->getMessage()]
            );
        }
    }

    public function rules(): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        return [
            'g-recaptcha-response' => 'required|string',
        ];
    }

    public function isEnabled(): bool
    {
        return CaptchaHelper::isEnabled() &&
               CaptchaHelper::getDriver() === 'google' &&
               CaptchaHelper::getGoogleVersion() === 'v3';
    }

    /**
     * reCAPTCHA v3 loads its API script from www.google.com and additional
     * runtime assets from www.gstatic.com. v3 is invisible so the iframe is
     * usually hidden, but the same www.google.com origin must be allowed in
     * frame-src for the underlying widget. Verification traffic is posted to
     * www.google.com.
     */
    public function cspDirectives(): array
    {
        return [
            'script-src' => ['https://www.google.com', 'https://www.gstatic.com'],
            'frame-src' => ['https://www.google.com'],
            'connect-src' => ['https://www.google.com'],
        ];
    }
}
