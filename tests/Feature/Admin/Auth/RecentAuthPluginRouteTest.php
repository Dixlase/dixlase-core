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

namespace Tests\Feature\Admin\Auth;

use App\Enums\MemberRole;
use App\Helpers\AdminHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\RequireRecentAuthentication;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The `recent_auth` middleware is Plugin API (dixlase-core#1146): a plugin
 * puts it on its own admin route and gets what a core route gets. The
 * modal's check answers from the route's own middleware, so it has to find
 * a plugin route as well as a core one, and the middleware has to refuse a
 * script request there with the same 423.
 *
 * The routes are registered the way PluginServiceProvider registers a
 * plugin's `routes/admin.php`: under the admin URL, behind the member
 * guard, named in the plugin's namespace.
 */
class RecentAuthPluginRouteTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            ContentSecurityPolicy::class,
            EnsureEmailIsVerified::class,
        ]);

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';

        Route::group([
            'prefix' => AdminHelper::getAdminUrl(),
            'middleware' => ['web', 'auth:member'],
        ], function () {
            Route::post('demo-plugin/export', fn () => response()->json(['exported' => true]))
                ->middleware('recent_auth')
                ->name('demo-plugin::admin.export');
            Route::post('demo-plugin/rotate-key', fn () => response()->json(['rotated' => true]))
                ->middleware('recent_auth:5')
                ->name('demo-plugin::admin.rotate-key');
            Route::post('demo-plugin/save', fn () => response()->json(['saved' => true]))
                ->name('demo-plugin::admin.save');
        });
        Route::getRoutes()->refreshNameLookups();

        $this->member = Member::factory()->create([
            'account_name' => 'owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('correct-password'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        unset($_ENV['INSTALLED']);

        parent::tearDown();
    }

    private function required(string $routeName): bool
    {
        return $this->postJson(route('admin.recent-auth.check'), ['url' => route($routeName), 'method' => 'POST'])
            ->assertOk()
            ->json('required');
    }

    private function confirm(): void
    {
        $this->postJson(route('admin.recent-auth.password'), ['password' => 'correct-password'])
            ->assertOk()
            ->assertExactJson(['success' => true]);
    }

    public function test_the_check_asks_for_a_confirmation_on_a_guarded_plugin_route(): void
    {
        $this->actingAs($this->member, 'member');

        $this->assertTrue($this->required('demo-plugin::admin.export'));
        $this->assertFalse($this->required('demo-plugin::admin.save'));

        $this->confirm();

        $this->assertFalse($this->required('demo-plugin::admin.export'));
    }

    public function test_a_script_request_to_a_guarded_plugin_route_gets_423_until_confirmed(): void
    {
        $this->actingAs($this->member, 'member')
            ->postJson(route('demo-plugin::admin.export'))
            ->assertStatus(423)
            ->assertHeader(RequireRecentAuthentication::HEADER, route('admin.recent-auth.show'))
            ->assertJson(['redirect' => route('admin.recent-auth.show')]);

        $this->confirm();

        $this->postJson(route('demo-plugin::admin.export'))
            ->assertOk()
            ->assertExactJson(['exported' => true]);
    }

    public function test_a_plugin_route_can_ask_for_a_shorter_window(): void
    {
        $this->actingAs($this->member, 'member');
        $this->confirm();

        $this->travel(6)->minutes();

        $this->assertTrue($this->required('demo-plugin::admin.rotate-key'));
        $this->assertFalse($this->required('demo-plugin::admin.export'));
        $this->postJson(route('demo-plugin::admin.rotate-key'))->assertStatus(423);
    }
}
