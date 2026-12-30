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

namespace Tests\Feature\Security;

use App\Helpers\TwoFaHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The passkey login endpoints are rate limited per IP.
 *
 * The lockout counts refused challenges, but a challenge for an eligible
 * member and a failed assertion are not refusals it sees, so without a cap
 * both could be requested without limit. Challenge and verify share one
 * counter of 20 requests a minute per IP.
 */
class PasskeyLoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private const LIMIT = 20;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            ContentSecurityPolicy::class,
        ]);

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';

        $this->mock(TwoFaHelper::class, function ($mock): void {
            $mock->shouldReceive('isMailConfigured')->andReturn(true);
        });
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        unset($_ENV['INSTALLED']);

        parent::tearDown();
    }

    private function verifyFrom(string $ip): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson(route('admin.login.passkey.verify'), []);
    }

    public function test_verify_answers_429_past_the_limit(): void
    {
        for ($i = 0; $i < self::LIMIT; $i++) {
            $this->verifyFrom('203.0.113.10')->assertStatus(422);
        }

        $response = $this->verifyFrom('203.0.113.10');

        $response->assertStatus(429)
            ->assertJson(['success' => false])
            ->assertHeader('Retry-After');
        $this->assertSame(
            __('auth.throttle', ['seconds' => $response->headers->get('Retry-After')]),
            $response->json('error')
        );
    }

    public function test_challenge_and_verify_share_the_counter(): void
    {
        for ($i = 0; $i < self::LIMIT; $i++) {
            $this->verifyFrom('203.0.113.11')->assertStatus(422);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])
            ->postJson(route('admin.login.passkey.challenge'), ['login' => 'someone@example.com'])
            ->assertStatus(429);
    }

    public function test_the_limit_is_per_ip(): void
    {
        for ($i = 0; $i < self::LIMIT; $i++) {
            $this->verifyFrom('203.0.113.12');
        }
        $this->verifyFrom('203.0.113.12')->assertStatus(429);

        $this->verifyFrom('203.0.113.13')->assertStatus(422);
    }
}
