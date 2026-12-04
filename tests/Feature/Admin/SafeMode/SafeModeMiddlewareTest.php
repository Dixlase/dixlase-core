<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature\Admin\SafeMode;

use App\Enums\AuthenticationMode;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * SafeMode ミドルウェアのテスト
 *
 * テスト専用ルートを使用してセーフモードの有効化・セッション保持を検証する。
 * admin.dashboard は環境依存が多いため、web ミドルウェアグループのテストルートを使用。
 */
class SafeModeMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private Member $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        $this->superAdmin = Member::create([
            'account_name' => 'superadmin',
            'display_name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
            'two_fa_mode' => AuthenticationMode::Disabled,
        ]);

        // テスト専用ルート（web ミドルウェアグループを通す）
        Route::middleware('web')->get('/test-safe-mode', function () {
            return response('ok');
        })->name('test.safe-mode');
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        $_SERVER['INSTALLED'] = 'false';

        parent::tearDown();
    }

    /**
     * Follow a ?safe= link the way a browser would: the link leads to the
     * confirmation, and the modes come on only from its POST.
     */
    private function turnOnThrough(string $url): void
    {
        $confirm = $this->get($url)->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith(route('admin.safe-mode.confirm'), (string) $confirm);

        $this->get((string) $confirm)->assertOk();
        $this->post(route('admin.safe-mode.enable'))->assertRedirect(url('/test-safe-mode'));
    }

    private function confirmUrl(string $modes, string $return): string
    {
        return route('admin.safe-mode.confirm', ['modes' => $modes, 'return' => $return]);
    }

    public function test_a_safe_link_asks_before_turning_anything_on(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->get('/test-safe-mode?safe=csp')
            ->assertRedirect($this->confirmUrl('csp', url('/test-safe-mode')));
        $this->assertNull(session('safe_mode_pending'));

        $this->get($this->confirmUrl('csp', url('/test-safe-mode')))->assertOk();

        $this->assertNull(session('safe_mode_csp'));
        $this->assertSame(['modes' => ['csp'], 'return' => url('/test-safe-mode')], session('safe_mode_pending'));
    }

    public function test_safe_csp_activates_csp_mode(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->turnOnThrough('/test-safe-mode?safe=csp');

        $this->assertTrue(session('safe_mode_csp'));
        $this->assertNull(session('safe_mode_pending'));
    }

    public function test_safe1_activates_csp_mode_for_backward_compat(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->turnOnThrough('/test-safe-mode?safe=1');

        $this->assertTrue(session('safe_mode_csp'));
    }

    public function test_safe_plugins_activates_plugins_mode(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->turnOnThrough('/test-safe-mode?safe=plugins');

        $this->assertTrue(session('safe_mode_plugins'));
    }

    public function test_safe_theme_activates_theme_mode(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->turnOnThrough('/test-safe-mode?safe=theme');

        $this->assertTrue(session('safe_mode_theme'));
    }

    public function test_comma_separated_activates_multiple_modes(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->turnOnThrough('/test-safe-mode?safe=csp,plugins');

        $this->assertTrue(session('safe_mode_csp'));
        $this->assertTrue(session('safe_mode_plugins'));
    }

    public function test_a_mode_already_on_is_not_asked_again(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->turnOnThrough('/test-safe-mode?safe=csp');

        $this->get('/test-safe-mode?safe=csp')->assertOk();

        $this->assertNull(session('safe_mode_pending'));
    }

    public function test_the_return_keeps_the_other_query_parameters(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->get('/test-safe-mode?page=2&safe=csp')
            ->assertRedirect($this->confirmUrl('csp', url('/test-safe-mode').'?page=2'));
    }

    public function test_the_confirmation_only_returns_to_this_site(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        foreach (['https://evil.example/', '//evil.example/', 'javascript:alert(1)', '/\\evil.example', 'http://localhost:8443/'] as $return) {
            $this->get($this->confirmUrl('csp', $return))->assertOk();
            $this->assertSame(route('admin.dashboard'), session('safe_mode_pending')['return'], $return);
        }
    }

    public function test_the_confirmation_shows_the_modes_and_works_without_a_pending_request(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->get($this->confirmUrl('csp,theme', url('/test-safe-mode')))
            ->assertOk()
            ->assertSee(__('admin/safe-mode.csp_label'))
            ->assertSee(__('admin/safe-mode.theme_label'))
            ->assertDontSee(__('admin/safe-mode.plugins_label'))
            ->assertSee(route('admin.safe-mode.enable'), false);

        $this->post(route('admin.safe-mode.enable'));

        // Nothing left to ask: the confirmation goes back, and the POST alone does nothing.
        $this->get($this->confirmUrl('csp,theme', url('/test-safe-mode')))->assertRedirect(url('/test-safe-mode'));
        $this->post(route('admin.safe-mode.enable'))->assertRedirect(route('admin.dashboard'));
        $this->assertNull(session('safe_mode_pending'));
    }

    public function test_only_a_super_admin_reaches_the_confirmation(): void
    {
        $admin = Member::create([
            'account_name' => 'plainadmin',
            'display_name' => 'Admin',
            'email' => 'plainadmin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::ADMIN,
            'status' => MemberStatus::Active,
            'two_fa_mode' => AuthenticationMode::Disabled,
        ]);
        $this->actingAs($admin, 'member');

        $this->get('/test-safe-mode?safe=csp')->assertOk();
        $this->assertNull(session('safe_mode_pending'));

        $this->get($this->confirmUrl('csp', url('/test-safe-mode')))->assertForbidden();
        $this->post(route('admin.safe-mode.enable'))->assertForbidden();
        $this->assertNull(session('safe_mode_csp'));
    }

    public function test_unauthenticated_user_cannot_activate_safe_mode(): void
    {
        $this->get('/test-safe-mode?safe=csp');

        $this->assertNull(session('safe_mode_csp'));
        $this->assertNull(session('safe_mode_pending'));
    }

    public function test_invalid_mode_is_ignored(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->get('/test-safe-mode?safe=invalid')->assertOk();

        $this->assertNull(session('safe_mode_csp'));
        $this->assertNull(session('safe_mode_plugins'));
        $this->assertNull(session('safe_mode_theme'));
        $this->assertNull(session('safe_mode_pending'));
    }

    public function test_safe_mode_is_persistent_in_session(): void
    {
        $this->actingAs($this->superAdmin, 'member');

        $this->turnOnThrough('/test-safe-mode?safe=csp');
        $this->assertTrue(session('safe_mode_csp'));

        // A later request without the parameter keeps it
        $this->get('/test-safe-mode')->assertOk();
        $this->assertTrue(session('safe_mode_csp'));
    }
}
