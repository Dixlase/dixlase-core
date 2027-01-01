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
use App\Presenters\Admin\ExtensionCardPresenter;
use App\Services\Theme\EnabledThemeLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Mockery;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * Small mismatches between the theme screens and the plugin screens
 * (dixlase-core#1535).
 */
class ThemeScreenMismatchesTest extends TestCase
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
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_inactive_default_theme_offers_no_uninstall(): void
    {
        $default = $this->makeTheme(config('themes.default_theme_slug', 'dixlase-onepage'), 'DefaultTheme');
        $other = $this->makeTheme('other-theme', 'OtherTheme');

        $defaultCard = ExtensionCardPresenter::forTheme($default, null);
        $otherCard = ExtensionCardPresenter::forTheme($other, null);

        $this->assertTrue($defaultCard['isDefault']);
        $this->assertFalse($otherCard['isDefault']);

        $this->assertStringNotContainsString(
            'uninstallThemeForm-'.$default->id,
            $this->renderActions($defaultCard)
        );
        $this->assertStringContainsString(
            'uninstallThemeForm-'.$other->id,
            $this->renderActions($otherCard)
        );
    }

    public function test_pending_signature_is_shown_as_pending_verification(): void
    {
        $theme = $this->makeTheme('pending-theme', 'PendingTheme');
        $theme->permission_summary = [
            'has_permissions' => true,
            'signature' => ['status' => 'pending_verification'],
            'audit' => ['audited_at' => now()->toDateTimeString()],
        ];

        $html = $this->renderCardBody(ExtensionCardPresenter::forTheme($theme, null));

        $this->assertStringContainsString(__('admin/settings/themes/index.permissions.signature_pending_verification'), $html);
        $this->assertStringNotContainsString(__('admin/settings/themes/index.verification.signature_valid'), $html);
    }

    public function test_simple_mode_card_shows_only_health_and_operation(): void
    {
        $theme = $this->makeTheme('simple-theme', 'SimpleTheme');
        $theme->permission_summary = ['has_permissions' => true, 'audit' => []];

        $card = ExtensionCardPresenter::forTheme($theme, null);
        $html = $this->renderCardBody($card, true);

        // Not scanned yet: both simple rows read "unknown"
        $this->assertSame(__('admin/settings/themes/index.simple.unknown'), $card['simpleHealthLabel']);
        $this->assertStringContainsString(__('admin/settings/themes/index.simple.unknown'), $html);
        // The normal-mode rows are not rendered
        $this->assertStringNotContainsString(__('admin/settings/themes/index.badge_labels.csp'), $html);
        $this->assertStringNotContainsString('theme-audit-btn', $html);

        // Normal mode still renders every row
        $normal = $this->renderCardBody($card, false);
        $this->assertStringContainsString(__('admin/settings/themes/index.badge_labels.csp'), $normal);
    }

    public function test_index_passes_simple_mode_to_the_cards(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.settings.themes.index'));

        $response->assertOk();
        $response->assertViewHas('isSimpleMode', AdminModeHelper::isSimpleMode());
    }

    public function test_online_download_asks_for_confirmation(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.settings.themes.add'));

        $response->assertOk();
        $response->assertSee('id="confirmDownloadThemeModal"', false);
        $response->assertSee('id="confirmDownloadThemeBtn"', false);
        $response->assertSee(__('admin/settings/themes/add.online.download_confirm_title'));
    }

    public function test_delete_refuses_the_default_theme(): void
    {
        $this->makeTheme(config('themes.default_theme_slug', 'dixlase-onepage'), 'DefaultTheme');

        Artisan::shouldReceive('call')->never();

        $this->actingAs($this->admin, 'member')
            ->from(route('admin.settings.themes.index'))
            ->post(route('admin.settings.themes.delete'), ['directory' => 'DefaultTheme'])
            ->assertSessionHas('error', __('http/controllers/admin/settings/admin_themes_settings_controller.default_theme_cannot_uninstall'));
    }

    public function test_delete_refuses_a_theme_a_site_uses(): void
    {
        $theme = $this->makeTheme('used-theme', 'UsedTheme');

        $lookup = Mockery::mock(EnabledThemeLookup::class);
        $lookup->shouldReceive('idsOnAnySite')->andReturn([(int) $theme->id]);
        $lookup->shouldReceive('currentId')->andReturn((int) $theme->id);
        $this->app->instance(EnabledThemeLookup::class, $lookup);

        Artisan::shouldReceive('call')->never();

        $this->actingAs($this->admin, 'member')
            ->from(route('admin.settings.themes.index'))
            ->post(route('admin.settings.themes.delete'), ['directory' => 'UsedTheme'])
            ->assertSessionHas('error', __('http/controllers/admin/settings/admin_themes_settings_controller.active_theme_cannot_uninstall'));
    }

    public function test_index_highlights_only_a_theme_that_was_just_added(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->withSession(['uploaded_theme_directory' => 'NoSuchThemeDirectory'])
            ->get(route('admin.settings.themes.index'));

        $response->assertOk();
        $response->assertViewHas('justAddedThemeDirectory', null);

        $cards = $response->viewData('uninstalledThemeCards');
        if (empty($cards)) {
            $this->markTestIncomplete('No uninstalled theme on disk to highlight; only the refusal was checked.');
        }

        $directory = $cards[0]['directory'];
        $response = $this->actingAs($this->admin, 'member')
            ->withSession(['uploaded_theme_directory' => $directory])
            ->get(route('admin.settings.themes.index'));

        $response->assertViewHas('justAddedThemeDirectory', $directory);
        $response->assertSee('id="just-added-theme-'.$directory.'"', false);
    }

    private function makeTheme(string $slug, string $directory): Theme
    {
        return Theme::create([
            'name' => 'Theme '.$slug,
            'directory' => $directory,
            'slug' => $slug,
        ]);
    }

    /**
     * @param  array<string, mixed>  $card
     */
    private function renderActions(array $card): string
    {
        return view('admin::settings.themes.partials.installed-actions', [
            'card' => $card,
            'menuEditable' => true,
        ])->render();
    }

    /**
     * The card without its permission modal, which repeats the labels.
     *
     * @param  array<string, mixed>  $card
     */
    private function renderCardBody(array $card, bool $simpleMode = false): string
    {
        $html = view('admin::settings.themes.partials.theme-card', [
            'card' => $card,
            'menuEditable' => true,
            'isSimpleMode' => $simpleMode,
        ])->render();

        $modalAt = strpos($html, 'id="'.$card['permissionModalId'].'"');

        return $modalAt === false ? $html : substr($html, 0, $modalAt);
    }
}
