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

namespace Tests\Feature\Admin\Front;

use App\Enums\ContentEditorType;
use App\Enums\ContentStatus;
use App\Enums\ContentStorageType;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Helpers\AdminHelper;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\FrontPage;
use App\Models\Member;
use App\Models\RolePermissionOverride;
use App\Services\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Who is offered the front page screens and their controls (#1537).
 *
 * Every front page action requires Permission::SETTINGS_BASE
 * (administrator). The role defaults now say the same, so an editor is not
 * let in to a form whose buttons are always refused. A site whose role
 * settings still let a member below administrator in gets the screens in
 * their view-only state instead of controls that fail.
 */
class FrontPageRoleDefaultsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureEmailIsVerified::class);

        $adminTheme = config('themes.admin_theme', 'admin');
        $customFilesDir = base_path(config('custom.custom_files_dir', 'custom'));
        View::addNamespace('admin', [
            base_path("{$customFilesDir}/resources/views/{$adminTheme}"),
            resource_path("views/{$adminTheme}"),
        ]);

        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        FrontPage::create([
            'page_type' => 'main_content',
            'lang' => 'en',
            'content' => '# Hello',
            'editor_type' => ContentEditorType::MARKDOWN,
            'storage_type' => ContentStorageType::DATABASE,
            'status' => ContentStatus::PUBLISHED,
        ]);
    }

    protected function tearDown(): void
    {
        $_ENV['INSTALLED'] = 'false';
        $_SERVER['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_the_front_page_screens_default_to_administrator(): void
    {
        foreach (['front.index', 'front.edit', 'front.settings'] as $key) {
            $effective = PermissionRegistry::getEffective($key);

            $this->assertSame(MemberRole::ADMIN->value, $effective['access_roles'], $key);
            $this->assertSame(MemberRole::ADMIN->value, $effective['view_roles'], $key);
        }
    }

    public function test_an_editor_is_not_let_in_to_the_front_page_screens_by_default(): void
    {
        $editor = $this->member('editor', MemberRole::EDITOR);

        $this->actingAs($editor, 'member');
        $this->assertFalse(AdminHelper::canAccessMenu('front'));

        foreach (['admin.front.index', 'admin.front.edit', 'admin.front.revisions.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_an_administrator_may_change_the_front_page(): void
    {
        $admin = $this->member('admin', MemberRole::ADMIN);

        $response = $this->actingAs($admin, 'member')->get(route('admin.front.edit'));

        $response->assertOk();
        $response->assertViewHas('canPublishFile', true);
        $response->assertDontSee(__('common.view_only_page_notice'));
        $this->assertTrue(View::shared('menuEditable'));
    }

    public function test_a_widened_role_setting_shows_the_screens_view_only(): void
    {
        // A site that let editors in through the role settings: the screens
        // open, but every action still requires administrator.
        RolePermissionOverride::setCoreOverride('front.index', MemberRole::EDITOR->value, MemberRole::EDITOR->value);
        RolePermissionOverride::setCoreOverride('front.edit', MemberRole::EDITOR->value, MemberRole::EDITOR->value);
        PermissionRegistry::clearCache();

        $editor = $this->member('editor', MemberRole::EDITOR);
        $this->actingAs($editor, 'member');

        $edit = $this->get(route('admin.front.edit'));
        $edit->assertOk();
        $edit->assertViewHas('canPublishFile', false);
        $edit->assertSee(__('common.view_only_page_notice'));
        $this->assertFalse(View::shared('menuEditable'));

        $index = $this->get(route('admin.front.index'));
        $index->assertOk();
        $index->assertSee(__('common.view_only_page_notice'));

        $revisions = $this->get(route('admin.front.revisions.index'));
        $revisions->assertOk();
        $revisions->assertSee(__('common.view_only_page_notice'));
    }

    private function member(string $name, MemberRole $role): Member
    {
        return Member::create([
            'account_name' => $name,
            'display_name' => ucfirst($name),
            'email' => "{$name}@example.com",
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
            'status' => MemberStatus::Active,
        ]);
    }
}
