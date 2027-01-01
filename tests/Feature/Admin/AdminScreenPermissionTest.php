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

namespace Tests\Feature\Admin;

use App\Enums\AdminMode;
use App\Enums\MemberRole;
use App\Helpers\AdminModeHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\RolePermissionOverride;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Each admin route follows the role settings of the screen it belongs to,
 * not only those of the menu it sits under: the front page, members, basic
 * and security settings, themes, plugins, the cache screen and the logs.
 */
class AdminScreenPermissionTest extends TestCase
{
    use RefreshDatabase;

    private Member $admin;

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

        $adminTheme = config('themes.admin_theme', 'admin');
        View::addNamespace('admin', [resource_path("views/{$adminTheme}")]);

        // Every screen is shown in the detailed mode, so what is checked
        // here is the role settings alone.
        SiteSetting::setValue('admin_mode', (string) AdminMode::Advanced->value);
        AdminModeHelper::clearCache();

        $this->admin = $this->makeMember('screen-admin', MemberRole::ADMIN);
    }

    protected function tearDown(): void
    {
        AdminModeHelper::clearCache();
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';

        parent::tearDown();
    }

    private function makeMember(string $accountName, MemberRole $role): Member
    {
        return Member::factory()->create([
            'account_name' => $accountName,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
        ]);
    }

    /**
     * Change the role settings of one screen
     */
    private function setRoles(string $menuKey, MemberRole $access, MemberRole $view): void
    {
        RolePermissionOverride::create([
            'source_type' => 'core',
            'source_id' => null,
            'menu_key' => $menuKey,
            'access_roles' => $access->value,
            'view_roles' => $view->value,
            'updated_by' => $this->admin->id,
        ]);
    }

    /**
     * Leave the screen to super administrators only
     */
    private function restrictToSuperAdmin(string $menuKey): void
    {
        $this->setRoles($menuKey, MemberRole::SUPER_ADMIN, MemberRole::SUPER_ADMIN);
    }

    private function assertNotForbidden(TestResponse $response): void
    {
        $this->assertNotSame(403, $response->getStatusCode());
    }

    // ---- Front page ----

    public function test_the_front_page_settings_screen_follows_its_own_setting(): void
    {
        $this->restrictToSuperAdmin('front.settings');

        $this->actingAs($this->admin, 'member')->get(route('admin.front.settings'))->assertForbidden();
        $this->actingAs($this->admin, 'member')->post(route('admin.front.settings.store'), [])->assertForbidden();
    }

    public function test_editing_the_front_page_follows_the_edit_screen(): void
    {
        $this->restrictToSuperAdmin('front.edit');
        $as = $this->actingAs($this->admin, 'member');

        $as->get(route('admin.front.edit'))->assertForbidden();
        $as->get(route('admin.front.create'))->assertForbidden();
        $as->post(route('admin.front.store'), ['content' => 'blocked'])->assertForbidden();
        $as->put(route('admin.front.edit.update'), ['content' => 'blocked'])->assertForbidden();
        $as->post(route('admin.front.preview'), ['content' => 'blocked'])->assertForbidden();
        $as->post(route('admin.front.publish-file'))->assertForbidden();
        $as->post(route('admin.front.discard-file'))->assertForbidden();
        $as->delete(route('admin.front.destroy'))->assertForbidden();
        $as->get(route('admin.front.revisions.index'))->assertForbidden();
        $as->post(route('admin.front.revisions.restore', ['id' => 1]))->assertForbidden();
        $as->post(route('admin.front.revisions.protect', ['id' => 1]))->assertForbidden();
    }

    public function test_the_front_page_overview_follows_its_own_setting(): void
    {
        $this->restrictToSuperAdmin('front.index');

        $this->actingAs($this->admin, 'member')->get(route('admin.front.index'))->assertForbidden();
        $this->assertNotForbidden($this->actingAs($this->admin, 'member')->get(route('admin.front.edit')));
    }

    public function test_an_editor_stays_out_of_the_front_page_settings_by_default(): void
    {
        $editor = $this->makeMember('screen-editor', MemberRole::EDITOR);

        $this->actingAs($editor, 'member')->get(route('admin.front.settings'))->assertForbidden();
        $this->actingAs($editor, 'member')->post(route('admin.front.settings.store'), [])->assertForbidden();
        // Front page screens default to administrators and above, so the
        // overview is closed to an editor as well.
        $this->actingAs($editor, 'member')->get(route('admin.front.index'))->assertForbidden();
    }

    // ---- Members ----

    public function test_the_member_list_follows_its_own_setting(): void
    {
        $this->restrictToSuperAdmin('members.index');

        $this->actingAs($this->admin, 'member')->get(route('admin.members.index'))->assertForbidden();
        $this->assertNotForbidden($this->actingAs($this->admin, 'member')->get(route('admin.members.create')));
    }

    // ---- Basic and security settings ----

    public function test_the_basic_settings_overview_follows_its_own_setting(): void
    {
        // By default the overview is for super administrators, while the
        // maintenance screen under it is for administrators.
        $this->actingAs($this->admin, 'member')->get(route('admin.settings.base.index'))->assertForbidden();
        $this->assertNotForbidden($this->actingAs($this->admin, 'member')->get(route('admin.settings.base.maintenance')));
    }

    public function test_the_security_overview_follows_its_own_setting(): void
    {
        $this->setRoles('settings.security.password', MemberRole::ADMIN, MemberRole::ADMIN);

        $this->actingAs($this->admin, 'member')->get(route('admin.settings.security.index'))->assertForbidden();
        $this->assertNotForbidden($this->actingAs($this->admin, 'member')->get(route('admin.settings.security.password')));
    }

    // ---- Themes ----

    public function test_the_theme_add_screen_follows_its_own_setting(): void
    {
        $this->setRoles('settings.themes.index', MemberRole::ADMIN, MemberRole::ADMIN);
        $as = $this->actingAs($this->admin, 'member');

        $as->get(route('admin.settings.themes.add'))->assertForbidden();
        $as->get(route('admin.settings.themes.available-from-source'))->assertForbidden();
    }

    public function test_theme_list_operations_follow_the_list_edit_setting(): void
    {
        // The list can be viewed but not changed; the add screen can be used.
        $this->setRoles('settings.themes.index', MemberRole::SUPER_ADMIN, MemberRole::ADMIN);
        $this->setRoles('settings.themes.add', MemberRole::ADMIN, MemberRole::ADMIN);
        $as = $this->actingAs($this->admin, 'member');

        $as->post(route('admin.settings.themes.switch', ['id' => 1]))->assertForbidden();
        $as->post(route('admin.settings.themes.uninstall', ['id' => 1]))->assertForbidden();
        $as->post(route('admin.settings.themes.install'))->assertForbidden();
        $as->post(route('admin.settings.themes.audit-all'))->assertForbidden();
    }

    // ---- Plugins ----

    public function test_the_plugin_add_screen_follows_its_own_setting(): void
    {
        $this->setRoles('settings.plugins.index', MemberRole::ADMIN, MemberRole::ADMIN);
        $as = $this->actingAs($this->admin, 'member');

        $as->get(route('admin.settings.plugins.add'))->assertForbidden();
        $as->get(route('admin.settings.plugins.show-online', ['slug' => 'sample']))->assertForbidden();
        $as->get(route('admin.settings.plugins.available-from-source'))->assertForbidden();
        $as->post(route('admin.settings.plugins.upload'))->assertForbidden();
        $as->post(route('admin.settings.plugins.download-from-source'))->assertForbidden();
        $as->post(route('admin.settings.plugins.install'))->assertForbidden();
    }

    public function test_plugin_list_operations_follow_the_list_edit_setting(): void
    {
        $this->setRoles('settings.plugins.index', MemberRole::SUPER_ADMIN, MemberRole::ADMIN);
        $this->setRoles('settings.plugins.add', MemberRole::ADMIN, MemberRole::ADMIN);
        $as = $this->actingAs($this->admin, 'member');

        $as->post(route('admin.settings.plugins.enable', ['id' => 1]))->assertForbidden();
        $as->post(route('admin.settings.plugins.disable', ['id' => 1]))->assertForbidden();
        $as->post(route('admin.settings.plugins.uninstall', ['id' => 1]))->assertForbidden();
        $as->post(route('admin.settings.plugins.delete'))->assertForbidden();
        $as->post(route('admin.settings.plugins.audit-all'))->assertForbidden();
        $as->post(route('admin.settings.plugins.check-updates'))->assertForbidden();
    }

    // ---- System: cache and logs ----

    public function test_the_cache_screen_follows_its_own_setting(): void
    {
        $this->restrictToSuperAdmin('settings.systems.cache');

        $this->actingAs($this->admin, 'member')->get(route('admin.settings.systems.cache'))->assertForbidden();
    }

    public function test_the_file_log_follows_its_own_setting(): void
    {
        $this->restrictToSuperAdmin('settings.systems.logs.files');
        $as = $this->actingAs($this->admin, 'member');

        $as->get(route('admin.settings.systems.logs.files'))->assertForbidden();
        $as->post(route('admin.settings.systems.logs.clear', ['type' => 'admin']))->assertForbidden();
        $as->post(route('admin.settings.systems.logs.test'))->assertForbidden();
        $this->assertNotForbidden($as->get(route('admin.settings.systems.logs.index')));
    }

    public function test_the_audit_log_follows_its_own_setting(): void
    {
        $this->restrictToSuperAdmin('settings.systems.logs.audit');
        $as = $this->actingAs($this->admin, 'member');

        $as->get(route('admin.settings.systems.logs.index'))->assertForbidden();
        $as->get(route('admin.settings.systems.logs.audit.export'))->assertForbidden();
        $as->post(route('admin.settings.systems.logs.audit.cleanup'))->assertForbidden();
        $this->assertNotForbidden($as->get(route('admin.settings.systems.logs.files')));
    }

    // ---- Default roles ----

    public function test_default_roles_still_open_their_screens(): void
    {
        $as = $this->actingAs($this->admin, 'member');

        foreach ([
            'admin.front.index',
            'admin.front.edit',
            'admin.front.settings',
            'admin.front.revisions.index',
            'admin.members.index',
            'admin.settings.base.maintenance',
            'admin.settings.systems.cache',
            'admin.settings.systems.logs.index',
            'admin.settings.systems.logs.files',
        ] as $routeName) {
            $status = $as->get(route($routeName))->getStatusCode();
            $this->assertNotSame(403, $status, "{$routeName} answered 403");
            $this->assertLessThan(500, $status, "{$routeName} answered {$status}");
        }

        $superAdmin = $this->makeMember('screen-super', MemberRole::SUPER_ADMIN);
        foreach ([
            'admin.settings.base.index',
            'admin.settings.security.index',
            'admin.settings.themes.add',
            'admin.settings.plugins.index',
            'admin.settings.plugins.add',
        ] as $routeName) {
            $status = $this->actingAs($superAdmin, 'member')->get(route($routeName))->getStatusCode();
            $this->assertNotSame(403, $status, "{$routeName} answered 403");
            $this->assertLessThan(500, $status, "{$routeName} answered {$status}");
        }
    }
}
