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

namespace Tests\Unit\Middleware;

use App\Http\Middleware\AuthenticateApiKey;
use App\Models\ApiKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Failed API key authentications are limited per IP.
 *
 * ThrottleApiRequest runs after authentication, so it never saw a request
 * without a valid key. AuthenticateApiKey now counts those itself and
 * refuses the IP with 429 before the key lookup once it is past the limit,
 * while a valid key keeps its own per-key limit downstream.
 */
class AuthenticateApiKeyFailureLimitTest extends TestCase
{
    use RefreshDatabase;

    private function send(string $ip, ?string $bearer): Response
    {
        $request = Request::create('/api/test', 'GET', server: ['REMOTE_ADDR' => $ip]);
        if ($bearer !== null) {
            $request->headers->set('Authorization', 'Bearer '.$bearer);
        }

        return (new AuthenticateApiKey())->handle($request, fn () => response()->json(['ok' => true]));
    }

    public function test_an_ip_past_the_limit_of_invalid_keys_receives_429(): void
    {
        for ($i = 0; $i < AuthenticateApiKey::FAILED_ATTEMPTS_PER_MINUTE; $i++) {
            $this->assertSame(401, $this->send('203.0.113.30', 'dxl_live_invalid_key_12345678')->getStatusCode());
        }

        $response = $this->send('203.0.113.30', 'dxl_live_invalid_key_12345678');

        $this->assertSame(429, $response->getStatusCode());
        $this->assertTrue($response->headers->has('Retry-After'));
        $this->assertSame('too_many_requests', json_decode((string) $response->getContent(), true)['error']['code']);
    }

    public function test_missing_keys_count_too(): void
    {
        for ($i = 0; $i < AuthenticateApiKey::FAILED_ATTEMPTS_PER_MINUTE; $i++) {
            $this->assertSame(401, $this->send('203.0.113.31', null)->getStatusCode());
        }

        $this->assertSame(429, $this->send('203.0.113.31', null)->getStatusCode());
    }

    public function test_once_limited_even_a_valid_key_from_that_ip_waits(): void
    {
        $valid = ApiKey::generate('Valid Key', ApiKey::ENV_TEST, [ApiKey::SCOPE_READ_CONTENT])['plain_key'];

        for ($i = 0; $i < AuthenticateApiKey::FAILED_ATTEMPTS_PER_MINUTE; $i++) {
            $this->send('203.0.113.32', 'dxl_live_invalid_key_12345678');
        }

        $this->assertSame(429, $this->send('203.0.113.32', $valid)->getStatusCode());
    }

    public function test_valid_keys_are_not_counted_and_other_ips_are_unaffected(): void
    {
        $valid = ApiKey::generate('Valid Key', ApiKey::ENV_TEST, [ApiKey::SCOPE_READ_CONTENT])['plain_key'];

        for ($i = 0; $i < AuthenticateApiKey::FAILED_ATTEMPTS_PER_MINUTE + 5; $i++) {
            $this->assertSame(200, $this->send('203.0.113.33', $valid)->getStatusCode());
        }

        for ($i = 0; $i < AuthenticateApiKey::FAILED_ATTEMPTS_PER_MINUTE; $i++) {
            $this->send('203.0.113.34', 'dxl_live_invalid_key_12345678');
        }
        $this->assertSame(429, $this->send('203.0.113.34', 'dxl_live_invalid_key_12345678')->getStatusCode());
        $this->assertSame(200, $this->send('203.0.113.33', $valid)->getStatusCode());
    }
}
