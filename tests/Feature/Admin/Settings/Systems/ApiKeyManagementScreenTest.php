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

namespace Tests\Feature\Admin\Settings\Systems;

use App\Actions\Api\GenerateApiKeyAction;
use App\Actors\MemberActor;
use App\Contracts\Repositories\ApiSettingRepositoryInterface;
use App\Enums\AdminMode;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Helpers\AdminModeHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\ApiKey;
use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * The API management screen (#1582, #1583).
 *
 * Keys can be deleted while the API is off, so an operator who switched the
 * API off because a key may have leaked does not have to switch it back on
 * to remove that key. A key without its own rate limit says it uses the
 * default limit, because no key is unlimited.
 */
class ApiKeyManagementScreenTest extends TestCase
{
    use RefreshDatabase;

    private Member $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        // The menu middleware stays on: the screen is shown in advanced mode.
        $this->withoutMiddleware([
            CheckInstallationReady::class,
            ContentSecurityPolicy::class,
            EnsureEmailIsVerified::class,
        ]);

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';

        View::addNamespace('admin', [resource_path('views/'.config('themes.admin_theme', 'admin'))]);

        SiteSetting::setValue('admin_mode', (string) AdminMode::Advanced->value);
        AdminModeHelper::clearCache();

        $this->superAdmin = Member::factory()->create([
            'account_name' => 'apiadmin',
            'display_name' => 'API Admin',
            'email' => 'apiadmin@example.test',
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
        ]);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_a_key_is_deleted_while_the_api_is_off(): void
    {
        $this->turnApiOff();
        $key = $this->key('Leaked key');

        $this->actingAs($this->superAdmin, 'member')
            ->delete(route('admin.settings.systems.api.revoke-key', $key->id))
            ->assertRedirect(route('admin.settings.systems.api'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('api_keys', ['id' => $key->id]);
    }

    public function test_every_key_is_deleted_while_the_api_is_off(): void
    {
        $this->turnApiOff();
        $this->key('First key');
        $this->key('Second key');

        $this->actingAs($this->superAdmin, 'member')
            ->delete(route('admin.settings.systems.api.revoke-all'))
            ->assertRedirect(route('admin.settings.systems.api'))
            ->assertSessionHas('success');

        $this->assertSame(0, ApiKey::count());
    }

    public function test_the_key_list_stays_usable_while_the_api_is_off(): void
    {
        $this->turnApiOff();
        $this->key('Leaked key');

        $html = $this->actingAs($this->superAdmin, 'member')
            ->get(route('admin.settings.systems.api'))
            ->assertOk()
            ->assertSee(__('admin/settings/systems/api.keys_while_disabled'))
            ->getContent();

        // The key section is no longer faded out and made unclickable.
        $this->assertDoesNotMatchRegularExpression(
            '/<section class="mt-8[^"]*"\s*:class="\{ \'opacity-50 pointer-events-none\'/',
            (string) $html,
        );
        // Regenerating still waits for the API to be on.
        $this->assertStringContainsString(':disabled="apiEnabled !== \'1\'"', (string) $html);
    }

    public function test_an_empty_rate_limit_is_shown_as_the_default_limit(): void
    {
        app(ApiSettingRepositoryInterface::class)->set('api_rate_limit', 250);

        $response = $this->actingAs($this->superAdmin, 'member')
            ->get(route('admin.settings.systems.api'))
            ->assertOk();

        $label = __('admin/settings/systems/api.rate_limit_default_value', ['count' => 250]);
        $response->assertSee($label);
        $response->assertSee('"rate_limit_default":'.json_encode($label), false);
        $response->assertDontSee('"unlimited"', false);
    }

    private function turnApiOff(): void
    {
        app(ApiSettingRepositoryInterface::class)->set('api_enabled', false);
    }

    private function key(string $name): ApiKey
    {
        $result = (new GenerateApiKeyAction())->execute(new MemberActor($this->superAdmin), [
            'name' => $name,
            'environment' => ApiKey::ENV_TEST,
            'scopes' => [ApiKey::SCOPE_READ_CONTENT],
            'rate_limit' => null,
            'allowed_ips' => null,
            'expires_at' => null,
            'description' => null,
        ]);

        /** @var ApiKey $key */
        $key = $result->model;

        return $key;
    }
}
