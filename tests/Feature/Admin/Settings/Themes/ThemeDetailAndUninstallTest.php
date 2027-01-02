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

namespace Tests\Feature\Admin\Settings\Themes;

use App\Enums\AdminMode;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Helpers\AdminModeHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\CheckMenuAccess;
use App\Http\Middleware\CheckMenuEdit;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\SiteSetting;
use App\Models\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Mockery;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * The theme detail page follows simple mode and view-only access as the list
 * does (dixlase-core#1586), and the uninstall screen reports a failed table
 * rollback as a failure (dixlase-core#1587).
 */
class ThemeDetailAndUninstallTest extends TestCase
{
    use BypassesRecentAuthentication;
    use RefreshDatabase;

    private Member $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            CheckMenuAccess::class,
            CheckMenuEdit::class,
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

        $this->admin = Member::create([
            'account_name' => 'testadmin',
            'display_name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
        ]);
    }

    protected function tearDown(): void
    {
        AdminModeHelper::clearCache();
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_detail_page_shows_only_health_and_operation_in_simple_mode(): void
    {
        $theme = $this->makeTheme();
        $this->setMode(AdminMode::Simple);

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.settings.themes.show', $theme->slug));

        $response->assertOk();
        $response->assertViewHas('isSimpleMode', true);
        $response->assertSee(__('admin/settings/themes/index.badge_labels.operation'));
        $response->assertDontSee(__('admin/settings/themes/index.operation_status_heading'));
    }

    public function test_detail_page_shows_the_full_breakdown_in_advanced_mode(): void
    {
        $theme = $this->makeTheme();
        $this->setMode(AdminMode::Advanced);

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.settings.themes.show', $theme->slug));

        $response->assertOk();
        $response->assertViewHas('isSimpleMode', false);
        $response->assertSee(__('admin/settings/themes/index.operation_status_heading'));
    }

    public function test_detail_page_disables_the_scan_button_for_view_only_members(): void
    {
        $theme = $this->makeTheme();

        View::share('menuEditable', false);
        $viewOnly = $this->scanButton($this->actingAs($this->admin, 'member')
            ->get(route('admin.settings.themes.show', $theme->slug))
            ->assertOk()
            ->getContent());

        View::share('menuEditable', true);
        $editable = $this->scanButton($this->actingAs($this->admin, 'member')
            ->get(route('admin.settings.themes.show', $theme->slug))
            ->assertOk()
            ->getContent());

        $this->assertMatchesRegularExpression('/\sdisabled[\s>=]/', $viewOnly);
        $this->assertStringContainsString(e(__('common.view_only_action_disabled')), $viewOnly);
        $this->assertDoesNotMatchRegularExpression('/\sdisabled[\s>=]/', $editable);
    }

    public function test_uninstall_reports_a_failed_table_rollback(): void
    {
        $theme = $this->makeTheme();

        Artisan::shouldReceive('call')
            ->with('dls:theme:uninstall', Mockery::on(fn ($options) => ($options['--rollback'] ?? false) === true))
            ->once()
            ->andReturn(1);
        Artisan::shouldReceive('output')->andReturn('');

        $this->actingAs($this->admin, 'member')
            ->from(route('admin.settings.themes.index'))
            ->post(route('admin.settings.themes.uninstall', $theme->id), ['remove_db_data' => '1'])
            ->assertRedirect(route('admin.settings.themes.index'))
            ->assertSessionHas('error', __('http/controllers/admin/settings/admin_themes_settings_controller.theme_uninstall_rollback_failed'))
            ->assertSessionMissing('success');
    }

    public function test_uninstall_reports_a_failed_command_without_rollback(): void
    {
        $theme = $this->makeTheme();

        Artisan::shouldReceive('call')->with('dls:theme:uninstall', Mockery::any())->once()->andReturn(1);
        Artisan::shouldReceive('output')->andReturn('');

        $this->actingAs($this->admin, 'member')
            ->from(route('admin.settings.themes.index'))
            ->post(route('admin.settings.themes.uninstall', $theme->id))
            ->assertSessionHas('error', __('http/controllers/admin/settings/admin_themes_settings_controller.theme_uninstallation_failed_general'))
            ->assertSessionMissing('success');
    }

    private function setMode(AdminMode $mode): void
    {
        SiteSetting::setValue('admin_mode', (string) $mode->value);
        AdminModeHelper::clearCache();
    }

    private function makeTheme(): Theme
    {
        return Theme::create([
            'name' => 'Detail Theme',
            'directory' => 'DetailTheme',
            'slug' => 'detail-theme',
            'installed_at' => now(),
        ]);
    }

    /**
     * The opening tag of the detail page's scan button.
     */
    private function scanButton(string $html): string
    {
        $this->assertSame(1, preg_match('/<button[^>]*theme-audit-btn[^>]*>/s', $html, $m), 'scan button not rendered');

        return $m[0];
    }
}
