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

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Helpers\IdentifierCheckHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Models\Member;
use App\Models\SecuritySetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * The login identifier check has a per-IP rate limit of its own, separate
 * from the login lockout.
 */
class AdminIdentifierCheckRateLimitTest extends TestCase
{
    use RefreshDatabase;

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

        Member::create([
            'account_name' => 'testadmin',
            'display_name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secure-password-123'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
        ]);

        SecuritySetting::setValue('login_attempt_limit_enabled', false);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    private function checkFrom(string $ip, string $login): \Illuminate\Testing\TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson(route('admin.login.check-identifier'), ['login' => $login]);
    }

    public function test_checks_past_the_limit_are_refused_with_429(): void
    {
        for ($i = 0; $i < IdentifierCheckHelper::CHECKS_PER_MINUTE; $i++) {
            $this->checkFrom('203.0.113.10', 'admin@example.com')->assertOk();
        }

        $response = $this->checkFrom('203.0.113.10', 'admin@example.com');

        $response->assertStatus(429);
        $this->assertNotNull($response->headers->get('Retry-After'));
        $response->assertJsonStructure(['message', 'errors' => ['login']]);
        $response->assertJsonMissing(['exists' => true]);
    }

    public function test_missing_and_existing_names_count_alike(): void
    {
        for ($i = 0; $i < IdentifierCheckHelper::CHECKS_PER_MINUTE; $i++) {
            $login = $i % 2 === 0 ? 'admin@example.com' : 'nobody-'.$i.'@example.com';
            $this->checkFrom('203.0.113.11', $login)->assertOk();
        }

        $this->checkFrom('203.0.113.11', 'nobody@example.com')->assertStatus(429);
    }

    public function test_the_limit_is_per_ip(): void
    {
        for ($i = 0; $i < IdentifierCheckHelper::CHECKS_PER_MINUTE; $i++) {
            $this->checkFrom('203.0.113.12', 'admin@example.com')->assertOk();
        }

        $this->checkFrom('203.0.113.12', 'admin@example.com')->assertStatus(429);
        $this->checkFrom('203.0.113.13', 'admin@example.com')->assertOk();
    }
}
