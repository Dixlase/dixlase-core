<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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

declare(strict_types=1);

namespace Tests\Feature\Admin\Settings\Security;

use App\Enums\AdminMode;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Helpers\AdminModeHelper;
use App\Helpers\ConfigHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\RequireRecentAuthentication;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\SiteSetting;
use App\Services\Security\RecentAuthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * The re-authentication window set on the security settings screen
 * (Session): its default, its bounds, its precedence over
 * ADMIN_RECENT_AUTH_MINUTES, and routes that name their own window (#1148).
 */
class RecentAuthWindowSettingTest extends TestCase
{
    use BypassesRecentAuthentication;
    use RefreshDatabase;

    private Member $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            EnsureEmailIsVerified::class,
        ]);

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';

        $adminTheme = config('themes.admin_theme', 'admin');
        $customFilesDir = base_path(config('custom.custom_files_dir', 'custom'));
        View::addNamespace('admin', [
            base_path("{$customFilesDir}/resources/views/{$adminTheme}"),
            resource_path("views/{$adminTheme}"),
        ]);

        SiteSetting::setValue('site_name', 'Test Site');
        SiteSetting::setValue('admin_mode', (string) AdminMode::Advanced->value);
        AdminModeHelper::clearCache();

        $this->superAdmin = Member::create([
            'account_name' => 'superadmin',
            'display_name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('password'),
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

    public function test_a_fresh_install_uses_fifteen_minutes(): void
    {
        $this->assertSame(15, RecentAuthentication::FALLBACK_MINUTES);
        $this->assertSame(15, (int) config('security.recent_auth.minutes'));
        $this->assertSame(15, RecentAuthentication::defaultMinutes());
    }

    public function test_the_environment_applies_while_the_screen_has_not_been_saved(): void
    {
        config(['security.recent_auth.minutes' => 40]);

        $this->assertSame(40, RecentAuthentication::defaultMinutes());
    }

    public function test_the_screen_wins_over_the_environment(): void
    {
        config(['security.recent_auth.minutes' => 40]);
        ConfigHelper::setRecentAuthMinutes(60);

        $this->assertSame(60, RecentAuthentication::defaultMinutes());
    }

    public function test_a_value_outside_the_bounds_is_kept_inside_them(): void
    {
        config(['security.recent_auth.minutes' => 0]);
        $this->assertSame(5, RecentAuthentication::defaultMinutes());

        config(['security.recent_auth.minutes' => 100000]);
        $this->assertSame(180, RecentAuthentication::defaultMinutes());

        ConfigHelper::setRecentAuthMinutes(1);
        $this->assertSame(5, RecentAuthentication::defaultMinutes());
    }

    public function test_the_screen_shows_the_current_window(): void
    {
        ConfigHelper::setRecentAuthMinutes(45);

        $this->actingAs($this->superAdmin, 'member')
            ->get(route('admin.settings.security.session'))
            ->assertOk()
            ->assertSee('name="recent_auth_minutes"', false)
            ->assertSee('value="45"', false);
    }

    public function test_saving_the_screen_stores_the_window_and_audits_it(): void
    {
        $this->actingAs($this->superAdmin, 'member')
            ->post(route('admin.settings.security.session.update'), [
                'session_lifetime' => 120,
                'session_encrypt' => true,
                'recent_auth_minutes' => 30,
            ])
            ->assertRedirect(route('admin.settings.security.session'))
            ->assertSessionHasNoErrors();

        $this->assertSame(30, RecentAuthentication::defaultMinutes());

        $log = AuditLog::query()->where('action', AuditLog::ACTION_SETTINGS_UPDATED)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('recent_auth_minutes', json_encode($log->toArray()) ?: '');
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function refusedWindows(): array
    {
        return [
            'below the minimum' => [4],
            'above the maximum' => [181],
            'zero, which would turn it off' => [0],
            'not a number' => ['soon'],
            'missing' => [null],
        ];
    }

    #[DataProvider('refusedWindows')]
    public function test_a_window_outside_the_bounds_is_refused(mixed $minutes): void
    {
        ConfigHelper::setRecentAuthMinutes(20);

        $payload = ['session_lifetime' => 120, 'session_encrypt' => true];
        if ($minutes !== null) {
            $payload['recent_auth_minutes'] = $minutes;
        }

        $this->actingAs($this->superAdmin, 'member')
            ->from(route('admin.settings.security.session'))
            ->post(route('admin.settings.security.session.update'), $payload)
            ->assertSessionHasErrors('recent_auth_minutes');

        $this->assertSame(20, RecentAuthentication::defaultMinutes());
    }

    public function test_the_bounds_themselves_are_accepted(): void
    {
        foreach ([RecentAuthentication::MIN_MINUTES, RecentAuthentication::MAX_MINUTES] as $minutes) {
            $this->actingAs($this->superAdmin, 'member')
                ->post(route('admin.settings.security.session.update'), [
                    'session_lifetime' => 120,
                    'session_encrypt' => true,
                    'recent_auth_minutes' => $minutes,
                ])
                ->assertSessionHasNoErrors();

            $this->assertSame($minutes, RecentAuthentication::defaultMinutes());
        }
    }

    public function test_the_configured_window_decides_how_long_a_confirmation_lasts(): void
    {
        ConfigHelper::setRecentAuthMinutes(30);
        $this->actingAs($this->superAdmin, 'member');

        $recent = app(RecentAuthentication::class);
        $recent->confirm($this->superAdmin->getKey());

        $this->travel(29)->minutes();
        $this->assertTrue($recent->isRecent($this->superAdmin->getKey()));

        $this->travel(2)->minutes();
        $this->assertFalse($recent->isRecent($this->superAdmin->getKey()));
    }

    public function test_a_route_that_names_its_own_window_keeps_it(): void
    {
        ConfigHelper::setRecentAuthMinutes(60);

        $this->assertSame(5, RequireRecentAuthentication::windowFor('5'));
        $this->assertSame(60, RequireRecentAuthentication::windowFor(null));
    }
}
