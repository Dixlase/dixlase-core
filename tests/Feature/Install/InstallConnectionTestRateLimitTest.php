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

namespace Tests\Feature\Install;

use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\ThrottleInstallConnectionTests;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The wizard's connection tests are rate limited per IP.
 *
 * Before installation anyone who reaches the site can call them, and each
 * one opens a connection to a host the caller chooses. The database and mail
 * tests share one counter; a refusal answers 429 in the JSON shape the
 * wizard's scripts read.
 */
class InstallConnectionTestRateLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            ContentSecurityPolicy::class,
        ]);

        // The wizard answers while the site is not installed.
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
    }

    /**
     * A database test the controller refuses at validation, so no
     * connection is attempted.
     */
    private function postDbTestFrom(string $ip): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson(route('install.install.test-db'), [
                'db_connection' => 'pgsql',
                'db_database' => 'dixlase',
            ]);
    }

    public function test_the_database_test_answers_429_past_the_limit(): void
    {
        for ($i = 0; $i < ThrottleInstallConnectionTests::PER_MINUTE; $i++) {
            $this->postDbTestFrom('203.0.113.20')->assertStatus(422);
        }

        $response = $this->postDbTestFrom('203.0.113.20');

        $response->assertStatus(429)
            ->assertJson(['success' => false])
            ->assertHeader('Retry-After');
        $this->assertSame(
            __('install/common.connection_test_throttled', ['seconds' => $response->headers->get('Retry-After')]),
            $response->json('message')
        );
    }

    public function test_the_mail_tests_share_the_counter(): void
    {
        for ($i = 0; $i < ThrottleInstallConnectionTests::PER_MINUTE; $i++) {
            $this->postDbTestFrom('203.0.113.21');
        }

        foreach (['install.mail.test-connection', 'install.mail.test-send'] as $route) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21'])
                ->postJson(route($route), [])
                ->assertStatus(429);
        }
    }

    public function test_the_limit_is_per_ip(): void
    {
        for ($i = 0; $i < ThrottleInstallConnectionTests::PER_MINUTE; $i++) {
            $this->postDbTestFrom('203.0.113.22');
        }
        $this->postDbTestFrom('203.0.113.22')->assertStatus(429);

        $this->postDbTestFrom('203.0.113.23')->assertStatus(422);
    }
}
