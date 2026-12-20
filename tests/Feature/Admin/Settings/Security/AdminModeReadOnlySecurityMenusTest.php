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

namespace Tests\Feature\Admin\Settings\Security;

use App\Enums\AdminMode;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\MenuVisibility;
use App\Helpers\AdminModeHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\SecuritySetting;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * Simple mode does not auto-configure IP access control or file
 * integrity, and a restriction set in advanced mode keeps applying after
 * the switch. Both menus are therefore shown read-only rather than
 * hidden: the admin can see what is in force, and cannot change it.
 */
class AdminModeReadOnlySecurityMenusTest extends TestCase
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

    public function test_both_menus_default_to_read_only_in_simple_mode(): void
    {
        $this->useMode(AdminMode::Simple);

        $this->assertSame(MenuVisibility::ReadOnly, AdminModeHelper::getMenuVisibility('settings.security.ip'));
        $this->assertSame(MenuVisibility::ReadOnly, AdminModeHelper::getMenuVisibility('settings.security.integrity'));
    }

    public function test_simple_mode_shows_the_ip_restrictions_read_only(): void
    {
        SecuritySetting::set('enable_blocked_admin_ips', '1');
        SecuritySetting::set('blocked_admin_ips', '192.0.2.10');
        $this->useMode(AdminMode::Simple);

        $response = $this->actingAs($this->superAdmin, 'member')
            ->get(route('admin.settings.security.ip'));

        $response->assertOk();
        $response->assertSee(__('components/admin/mode-readonly-banner.message'));
        $response->assertSee('192.0.2.10');
        $response->assertSee('<fieldset disabled', false);
    }

    public function test_simple_mode_refuses_an_ip_save(): void
    {
        SecuritySetting::set('enable_blocked_admin_ips', '1');
        SecuritySetting::set('blocked_admin_ips', '192.0.2.10');
        $this->useMode(AdminMode::Simple);

        $this->actingAs($this->superAdmin, 'member')
            ->post(route('admin.settings.security.ip.update'), [
                'enable_blocked_admin_ips' => '0',
                'blocked_admin_ips' => '',
            ])
            ->assertForbidden();

        $this->assertSame('192.0.2.10', (string) SecuritySetting::get('blocked_admin_ips'));
    }

    public function test_simple_mode_shows_file_integrity_read_only(): void
    {
        $this->useMode(AdminMode::Simple);

        $response = $this->actingAs($this->superAdmin, 'member')
            ->get(route('admin.settings.security.integrity'));

        $response->assertOk();
        $response->assertSee(__('components/admin/mode-readonly-banner.message'));
    }

    public function test_simple_mode_refuses_an_integrity_scan(): void
    {
        $this->useMode(AdminMode::Simple);

        $this->actingAs($this->superAdmin, 'member')
            ->post(route('admin.settings.security.integrity.scan'))
            ->assertForbidden();
    }

    public function test_advanced_mode_keeps_both_menus_editable(): void
    {
        $this->useMode(AdminMode::Advanced);

        foreach (['admin.settings.security.ip', 'admin.settings.security.integrity'] as $route) {
            $response = $this->actingAs($this->superAdmin, 'member')->get(route($route));

            $response->assertOk();
            $response->assertDontSee(__('components/admin/mode-readonly-banner.message'));
        }
    }

    private function useMode(AdminMode $mode): void
    {
        SiteSetting::setValue('admin_mode', (string) $mode->value);
        AdminModeHelper::clearCache();
    }
}
