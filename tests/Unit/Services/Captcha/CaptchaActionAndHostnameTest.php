<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

namespace Tests\Unit\Services\Captcha;

use App\Captcha\GoogleRecaptchaV2Driver;
use App\Captcha\GoogleRecaptchaV3Driver;
use App\Captcha\TurnstileCaptchaDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The reCAPTCHA v3 and Turnstile drivers refuse a token issued for another
 * action, and every driver refuses a token solved on another host when the
 * host name check is on.
 */
class CaptchaActionAndHostnameTest extends TestCase
{
    use RefreshDatabase;

    private const GOOGLE = 'https://www.google.com/recaptcha/api/siteverify';

    private const TURNSTILE = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://site.example.test']);
    }

    private function request(string $field = 'g-recaptcha-response'): Request
    {
        return Request::create('https://site.example.test/admin/login', 'POST', [$field => 'token']);
    }

    private function v3(): GoogleRecaptchaV3Driver
    {
        return new class(['secret_key' => 'secret', 'site_key' => 'site', 'min_score' => 0.5]) extends GoogleRecaptchaV3Driver
        {
            public function isEnabled(): bool
            {
                return true;
            }
        };
    }

    private function v2(): GoogleRecaptchaV2Driver
    {
        return new class(['secret_key' => 'secret', 'site_key' => 'site']) extends GoogleRecaptchaV2Driver
        {
            public function isEnabled(): bool
            {
                return true;
            }
        };
    }

    private function turnstile(): TurnstileCaptchaDriver
    {
        return new class(['site_key' => 'site', 'secret_key' => 'secret', 'theme' => 'auto']) extends TurnstileCaptchaDriver
        {
            public function isEnabled(): bool
            {
                return true;
            }
        };
    }

    // reCAPTCHA v3 -----------------------------------------------------------

    public function test_v3_accepts_the_expected_action(): void
    {
        Http::fake([self::GOOGLE => Http::response(['success' => true, 'score' => 0.9, 'action' => 'admin_login', 'hostname' => 'site.example.test'])]);

        $result = $this->v3()->withExpectedAction('admin_login')->verify($this->request());

        $this->assertTrue($result->isValid());
    }

    public function test_v3_refuses_another_action(): void
    {
        Http::fake([self::GOOGLE => Http::response(['success' => true, 'score' => 0.9, 'action' => 'dixlase_inquiry_inquiry_contact', 'hostname' => 'site.example.test'])]);

        $result = $this->v3()->withExpectedAction('admin_login')->verify($this->request());

        $this->assertFalse($result->isValid());
        $this->assertSame('action_mismatch', $result->getMetadata()['invalid_reason'] ?? null);
    }

    public function test_v3_compares_the_sanitised_form_key(): void
    {
        Http::fake([self::GOOGLE => Http::response(['success' => true, 'score' => 0.9, 'action' => 'dixlase_inquiry_inquiry_contact', 'hostname' => 'site.example.test'])]);

        $result = $this->v3()->withExpectedAction('dixlase-inquiry.inquiry_contact')->verify($this->request());

        $this->assertTrue($result->isValid());
    }

    public function test_v3_without_an_expected_action_skips_the_check(): void
    {
        Http::fake([self::GOOGLE => Http::response(['success' => true, 'score' => 0.9, 'action' => 'anything'])]);

        $this->assertTrue($this->v3()->verify($this->request())->isValid());
    }

    public function test_v3_hostname_is_not_checked_by_default(): void
    {
        Http::fake([self::GOOGLE => Http::response(['success' => true, 'score' => 0.9, 'action' => 'admin_login', 'hostname' => 'other.example.test'])]);

        $this->assertTrue($this->v3()->withExpectedAction('admin_login')->verify($this->request())->isValid());
    }

    public function test_v3_refuses_another_hostname_when_the_check_is_on(): void
    {
        config(['security.external_services.captcha_verify_hostname' => true]);
        Http::fake([self::GOOGLE => Http::response(['success' => true, 'score' => 0.9, 'action' => 'admin_login', 'hostname' => 'other.example.test'])]);

        $result = $this->v3()->withExpectedAction('admin_login')->verify($this->request());

        $this->assertFalse($result->isValid());
        $this->assertSame('hostname_mismatch', $result->getMetadata()['invalid_reason'] ?? null);
    }

    public function test_v3_accepts_the_site_hostname_when_the_check_is_on(): void
    {
        config(['security.external_services.captcha_verify_hostname' => true]);
        Http::fake([self::GOOGLE => Http::response(['success' => true, 'score' => 0.9, 'action' => 'admin_login', 'hostname' => 'SITE.example.test'])]);

        $this->assertTrue($this->v3()->withExpectedAction('admin_login')->verify($this->request())->isValid());
    }

    public function test_with_expected_action_does_not_change_the_shared_instance(): void
    {
        Http::fake([self::GOOGLE => Http::response(['success' => true, 'score' => 0.9, 'action' => 'other'])]);
        $driver = $this->v3();

        $driver->withExpectedAction('admin_login');

        $this->assertTrue($driver->verify($this->request())->isValid());
    }

    // reCAPTCHA v2 -----------------------------------------------------------

    public function test_v2_refuses_another_hostname_when_the_check_is_on(): void
    {
        config(['security.external_services.captcha_verify_hostname' => true]);
        Http::fake([self::GOOGLE => Http::response(['success' => true, 'hostname' => 'other.example.test'])]);

        $result = $this->v2()->verify($this->request());

        $this->assertFalse($result->isValid());
        $this->assertSame('hostname_mismatch', $result->getMetadata()['invalid_reason'] ?? null);
    }

    // Turnstile --------------------------------------------------------------

    public function test_turnstile_renders_the_action_as_data_action(): void
    {
        $html = $this->turnstile()->renderWidget(['action' => 'dixlase-inquiry.inquiry_contact']);

        $this->assertStringContainsString('data-action="dixlase-inquiry_inquiry_contact"', $html);
        $this->assertStringNotContainsString(' action="', $html);
    }

    public function test_turnstile_action_is_cut_to_its_limit(): void
    {
        $this->assertSame(32, strlen(TurnstileCaptchaDriver::sanitizeAction(str_repeat('a', 40))));
        $this->assertSame('submit', TurnstileCaptchaDriver::sanitizeAction('...'));
    }

    public function test_turnstile_accepts_the_expected_action(): void
    {
        Http::fake([self::TURNSTILE => Http::response(['success' => true, 'action' => 'admin_login', 'hostname' => 'site.example.test'])]);

        $result = $this->turnstile()->withExpectedAction('admin_login')->verify($this->request('cf-turnstile-response'));

        $this->assertTrue($result->isValid());
    }

    public function test_turnstile_refuses_another_action(): void
    {
        Http::fake([self::TURNSTILE => Http::response(['success' => true, 'action' => 'blog_comment', 'hostname' => 'site.example.test'])]);

        $result = $this->turnstile()->withExpectedAction('admin_login')->verify($this->request('cf-turnstile-response'));

        $this->assertFalse($result->isValid());
        $this->assertSame('action_mismatch', $result->getMetadata()['invalid_reason'] ?? null);
    }

    public function test_turnstile_refuses_another_hostname_when_the_check_is_on(): void
    {
        config(['security.external_services.captcha_verify_hostname' => true]);
        Http::fake([self::TURNSTILE => Http::response(['success' => true, 'action' => 'admin_login', 'hostname' => 'other.example.test'])]);

        $result = $this->turnstile()->withExpectedAction('admin_login')->verify($this->request('cf-turnstile-response'));

        $this->assertFalse($result->isValid());
        $this->assertSame('hostname_mismatch', $result->getMetadata()['invalid_reason'] ?? null);
    }
}
