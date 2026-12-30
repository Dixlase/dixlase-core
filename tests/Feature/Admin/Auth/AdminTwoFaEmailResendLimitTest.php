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

namespace Tests\Feature\Admin\Auth;

use App\Enums\AuthenticationMode;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Models\Member;
use App\Models\MemberTwoFaToken;
use App\Models\SecuritySetting;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Resending the two-factor e-mail code is limited on the server: by the
 * resend interval setting, and by a ceiling of resends per window.
 */
class AdminTwoFaEmailResendLimitTest extends TestCase
{
    use RefreshDatabase;

    private Member $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            ContentSecurityPolicy::class,
        ]);

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';

        $adminTheme = config('themes.admin_theme', 'admin');
        View::addNamespace('admin', [
            resource_path("views/{$adminTheme}"),
        ]);

        $this->admin = Member::create([
            'account_name' => 'testadmin',
            'display_name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secure-password-123'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
            'two_fa_mode' => AuthenticationMode::Always->value,
        ]);

        SecuritySetting::setValue('two_fa_mode', AuthenticationMode::Always->value);
        SecuritySetting::setValue('two_fa_expire_minutes', 5);
        SecuritySetting::setValue('two_fa_max_attempts', 5);
        SecuritySetting::setValue('two_fa_attempt_window', 15);
        SecuritySetting::setValue('two_fa_lockout_duration', 30);
        SecuritySetting::setValue('login_attempt_limit_enabled', false);

        SiteSetting::setValue('mail_connection_tested', true);
        SiteSetting::setValue('mail_send_tested', true);
        SiteSetting::setValue('mail_receive_tested', true);

        // TwoFaHelper::isMailConfigured() reads via ConfigHelper, which prefers
        // SiteSetting DB values over config(). Populate the keys it checks so
        // the helper recognises mail as configured.
        SiteSetting::setValue('mail_mailer', 'log');
        SiteSetting::setValue('mail_host', 'smtp.test');
        SiteSetting::setValue('mail_port', 587);
        SiteSetting::setValue('mail_from_address', 'noreply@example.test');

        // ConfigHelper reads the settings above only when an environment file
        // exists; give its config fallback the same values so the 2FA step is
        // reached either way.
        config([
            'mail.from.address' => 'noreply@example.test',
        ]);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    /**
     * Pass the password step, which sends the first code.
     */
    private function reachTwoFaStep(): void
    {
        $this->post(route('admin.login.store'), [
            'login' => 'admin@example.com',
            'password' => 'secure-password-123',
        ]);
    }

    /**
     * Replace the member's code with one issued the given seconds ago.
     */
    private function issueCodeSecondsAgo(int $seconds): void
    {
        MemberTwoFaToken::where('member_id', $this->admin->id)->delete();
        $token = MemberTwoFaToken::create([
            'member_id' => $this->admin->id,
            'code' => Hash::make('654321'),
            'expires_at' => now()->addMinutes(5),
        ]);
        $token->forceFill(['created_at' => now()->subSeconds($seconds)])->save();
    }

    public function test_resend_inside_the_interval_is_refused_with_the_time_left(): void
    {
        Mail::fake();
        SecuritySetting::setValue('two_fa_resend_interval_seconds', 60);
        $this->reachTwoFaStep();
        $this->issueCodeSecondsAgo(20);
        $before = MemberTwoFaToken::where('member_id', $this->admin->id)->value('id');

        $response = $this->postJson(route('admin.two-fa.email.resend'));

        $response->assertStatus(429);
        $response->assertJson(['success' => false]);
        $wait = (int) $response->headers->get('Retry-After');
        $this->assertGreaterThanOrEqual(39, $wait);
        $this->assertLessThanOrEqual(40, $wait);
        $this->assertSame($wait, $response->json('retry_after'));
        $this->assertSame(
            $before,
            MemberTwoFaToken::where('member_id', $this->admin->id)->value('id'),
            'A refused resend must not replace the code'
        );
    }

    public function test_resend_after_the_interval_sends_a_new_code(): void
    {
        Mail::fake();
        SecuritySetting::setValue('two_fa_resend_interval_seconds', 60);
        $this->reachTwoFaStep();
        $this->issueCodeSecondsAgo(61);

        $response = $this->postJson(route('admin.two-fa.email.resend'));

        $response->assertOk();
        $response->assertJson(['success' => true]);
    }

    public function test_resends_stop_at_the_ceiling_even_after_each_interval(): void
    {
        Mail::fake();
        SecuritySetting::setValue('two_fa_resend_interval_seconds', 60);
        $this->reachTwoFaStep();

        for ($i = 0; $i < 5; $i++) {
            $this->issueCodeSecondsAgo(61);
            $this->postJson(route('admin.two-fa.email.resend'))->assertOk();
        }

        $this->issueCodeSecondsAgo(61);
        $response = $this->postJson(route('admin.two-fa.email.resend'));

        $response->assertStatus(429);
        $response->assertJson(['success' => false]);
        $this->assertNotNull($response->headers->get('Retry-After'));
        $this->assertGreaterThan(60, (int) $response->json('retry_after'));
    }
}
