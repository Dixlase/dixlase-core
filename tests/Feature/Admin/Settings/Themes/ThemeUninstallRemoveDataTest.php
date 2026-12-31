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
 * The theme uninstall dialog offers to drop the theme's tables, like the
 * plugin dialog (dixlase-core#1534). The controller already honoured
 * remove_db_data; the dialog never sent it.
 */
class ThemeUninstallRemoveDataTest extends TestCase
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

    public function test_uninstall_dialog_offers_to_remove_the_theme_tables(): void
    {
        $html = view('admin::settings.themes.partials.installed-actions', [
            'card' => [
                'id' => 7,
                'name' => 'Test Theme',
                'isEnabled' => false,
                'hasSettings' => false,
                'hasEnableWarnings' => false,
                'enableModalId' => 'enableThemeModal-7',
                'enableWarnings' => [],
            ],
            'menuEditable' => true,
        ])->render();

        $form = $this->uninstallForm($html, 7);

        $this->assertStringContainsString('name="remove_db_data"', $form);
        $this->assertStringContainsString(
            strtok(__('admin/settings/themes/index.uninstall.remove_data_checkbox'), '<'),
            $form
        );
        // The label carries markup; it must not be shown escaped.
        $this->assertStringNotContainsString('&lt;br', $form);
    }

    public function test_uninstall_with_remove_db_data_rolls_the_tables_back(): void
    {
        $theme = $this->makeTheme();

        Artisan::shouldReceive('call')
            ->with('dls:theme:uninstall', Mockery::on(fn ($options) => ($options['--rollback'] ?? false) === true
                && $options['themeName'] === 'test-theme'))
            ->once()
            ->andReturn(0);

        $this->actingAs($this->admin, 'member')
            ->post(route('admin.settings.themes.uninstall', $theme->id), ['remove_db_data' => '1'])
            ->assertRedirect(route('admin.settings.themes.index'));
    }

    public function test_uninstall_without_remove_db_data_keeps_the_tables(): void
    {
        $theme = $this->makeTheme();

        Artisan::shouldReceive('call')
            ->with('dls:theme:uninstall', Mockery::on(fn ($options) => ! array_key_exists('--rollback', $options)))
            ->once()
            ->andReturn(0);

        $this->actingAs($this->admin, 'member')
            ->post(route('admin.settings.themes.uninstall', $theme->id))
            ->assertRedirect(route('admin.settings.themes.index'));
    }

    private function makeTheme(): Theme
    {
        return Theme::create([
            'name' => 'Test Theme',
            'directory' => 'TestTheme',
            'slug' => 'test-theme',
        ]);
    }

    /**
     * The markup of the uninstall form only, so the assertion cannot be met
     * by another form on the page.
     */
    private function uninstallForm(string $html, int $id): string
    {
        $start = strpos($html, 'id="uninstallThemeForm-'.$id.'"');
        $this->assertNotFalse($start, 'uninstall form not rendered');
        $end = strpos($html, '</form>', $start);
        $this->assertNotFalse($end);

        return substr($html, $start, $end - $start);
    }
}
