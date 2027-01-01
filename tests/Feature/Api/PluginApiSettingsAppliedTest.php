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

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Contracts\Repositories\ApiSettingRepositoryInterface;
use App\Models\ApiKey;
use App\Services\ApiRateLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * #1474: the API management screen's "Enable API" and "Default Rate Limit"
 * are applied to the `plugin.api` group, not only saved.
 */
class PluginApiSettingsAppliedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';

        Route::middleware('plugin.api')->get('/api/v1/test-1474/keyed', fn () => response()->json(['ok' => true]));
        Route::middleware('plugin.api.public')->get('/api/v1/test-1474/public', fn () => response()->json(['ok' => true]));

        RateLimiter::clear('api-auth-failure|127.0.0.1');
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_the_keyed_group_refuses_everything_while_the_api_is_off(): void
    {
        $this->setting('api_enabled', false);
        $key = ApiKey::generate('Test', ApiKey::ENV_LIVE)['plain_key'];

        $this->withToken($key)->getJson('/api/v1/test-1474/keyed')
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'api_disabled');
    }

    public function test_the_api_is_off_until_it_is_turned_on(): void
    {
        $key = ApiKey::generate('Test', ApiKey::ENV_LIVE)['plain_key'];

        $this->withToken($key)->getJson('/api/v1/test-1474/keyed')
            ->assertStatus(503);
    }

    public function test_a_refused_request_does_not_count_as_a_failed_authentication(): void
    {
        $this->setting('api_enabled', false);

        for ($i = 0; $i < 12; $i++) {
            $this->getJson('/api/v1/test-1474/keyed')->assertStatus(503);
        }

        $this->assertSame(0, RateLimiter::attempts('api-auth-failure|127.0.0.1'));
    }

    public function test_the_keyed_group_answers_once_the_api_is_on(): void
    {
        $this->setting('api_enabled', true);
        $key = ApiKey::generate('Test', ApiKey::ENV_LIVE)['plain_key'];

        $this->withToken($key)->getJson('/api/v1/test-1474/keyed')
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_the_public_group_answers_while_the_api_is_off(): void
    {
        $this->setting('api_enabled', false);

        $this->getJson('/api/v1/test-1474/public')->assertOk();
    }

    public function test_a_key_without_its_own_limit_uses_the_default_rate_limit(): void
    {
        $this->setting('api_enabled', true);
        $this->setting('api_rate_limit', 2);
        $key = ApiKey::generate('Test', ApiKey::ENV_LIVE)['plain_key'];

        $this->withToken($key)->getJson('/api/v1/test-1474/keyed')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', '2');
        $this->withToken($key)->getJson('/api/v1/test-1474/keyed')->assertOk();
        $this->withToken($key)->getJson('/api/v1/test-1474/keyed')->assertStatus(429);
    }

    public function test_a_key_with_its_own_limit_keeps_it(): void
    {
        $this->setting('api_enabled', true);
        $this->setting('api_rate_limit', 2);
        $key = ApiKey::generate('Test', ApiKey::ENV_LIVE, [], null, ['rate_limit' => 5])['plain_key'];

        $this->withToken($key)->getJson('/api/v1/test-1474/keyed')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', '5');
    }

    public function test_an_unreadable_default_falls_back_to_sixty(): void
    {
        $this->setting('api_rate_limit', 'not a number');

        $this->assertSame(ApiRateLimitService::FALLBACK_RATE_LIMIT, (new ApiRateLimitService())->defaultRateLimit());
    }

    public function test_an_explicit_default_overrides_the_setting(): void
    {
        $this->setting('api_rate_limit', 2);

        $this->assertSame(7, (new ApiRateLimitService())->setDefaultRateLimit(7)->defaultRateLimit());
        $this->assertSame(2, (new ApiRateLimitService())->defaultRateLimit());
    }

    private function setting(string $key, mixed $value): void
    {
        app(ApiSettingRepositoryInterface::class)->set($key, $value);
    }
}
