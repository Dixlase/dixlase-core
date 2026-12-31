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

namespace Tests\Feature\Admin\Members;

use App\Enums\MemberRole;
use App\Enums\Permission;
use App\Enums\PermissionGrantType;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\CustomRole;
use App\Models\CustomRolePermissionOverride;
use App\Models\Member;
use App\Models\RolePermissionOverride;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * A member cannot delete their own account from the admin screens
 * (issue #1477); the `member` command already refused it.
 */
class MemberSelfDeletionTest extends TestCase
{
    use BypassesRecentAuthentication;
    use RefreshDatabase;

    private Member $initialAdmin;

    private Member $secondOwner;

    private Member $staff;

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

        $this->initialAdmin = $this->member(['id' => 1, 'account_name' => 'owner', 'email' => 'owner@example.com', 'role' => MemberRole::SUPER_ADMIN]);
        $this->secondOwner = $this->member(['account_name' => 'second', 'email' => 'second@example.com', 'role' => MemberRole::SUPER_ADMIN]);
        $this->staff = $this->member(['account_name' => 'staff', 'email' => 'staff@example.com', 'role' => MemberRole::ADMIN]);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        unset($_ENV['INSTALLED']);

        parent::tearDown();
    }

    public function test_a_member_cannot_delete_their_own_account(): void
    {
        $this->actingAs($this->secondOwner, 'member')
            ->delete(route('admin.members.destroy', ['member' => $this->secondOwner->id]))
            ->assertRedirect(route('admin.members.index'))
            ->assertSessionHas('error', __('admin/members/index.messages.cannot_delete_self'));

        $this->assertNotSoftDeleted($this->secondOwner);
    }

    public function test_another_member_can_still_be_deleted(): void
    {
        $this->actingAs($this->secondOwner, 'member')
            ->delete(route('admin.members.destroy', ['member' => $this->staff->id]))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($this->staff);
    }

    public function test_the_initial_admin_keeps_its_own_message(): void
    {
        $this->actingAs($this->secondOwner, 'member')
            ->delete(route('admin.members.destroy', ['member' => 1]))
            ->assertSessionHas('error', __('admin/members/index.messages.initial_member_cannot_delete'));

        $this->assertNotSoftDeleted($this->initialAdmin);
    }

    public function test_a_member_cannot_delete_a_member_ranked_above_them(): void
    {
        // Deleting members is super-admin only by default. A site can hand it
        // to a lower role: the menu through the role permission settings,
        // the permission through a custom role.
        foreach (['members', 'members.index'] as $menuKey) {
            RolePermissionOverride::create([
                'source_type' => 'core',
                'source_id' => null,
                'menu_key' => $menuKey,
                'access_roles' => MemberRole::ADMIN->value,
                'view_roles' => MemberRole::ADMIN->value,
                'updated_by' => $this->initialAdmin->id,
            ]);
        }
        $role = CustomRole::create([
            'slug' => 'member-manager',
            'name' => ['en' => 'Member manager'],
            'base_role' => MemberRole::ADMIN,
        ]);
        CustomRolePermissionOverride::create([
            'site_id' => 1,
            'custom_role_id' => $role->id,
            'permission' => Permission::MEMBERS_DELETE->value,
            'grant_type' => PermissionGrantType::Grant,
        ]);
        $role->assignTo($this->staff);
        Cache::flush();

        $this->actingAs($this->staff, 'member')
            ->delete(route('admin.members.destroy', ['member' => $this->secondOwner->id]))
            ->assertRedirect(route('admin.members.index'))
            ->assertSessionHas('error', __('admin/members/index.messages.insufficient_permissions'));

        $this->assertNotSoftDeleted($this->secondOwner);
    }

    public function test_no_delete_button_for_your_own_account(): void
    {
        $this->actingAs($this->secondOwner, 'member')
            ->get(route('admin.members.index', ['status' => '']))
            ->assertOk()
            ->assertDontSee('id="deleteForm-'.$this->secondOwner->id.'"', false)
            ->assertDontSee('id="deleteForm-1"', false)
            ->assertSee('id="deleteForm-'.$this->staff->id.'"', false);

        $destroy = route('admin.members.destroy', ['member' => $this->secondOwner->id]);
        $this->actingAs($this->secondOwner, 'member')
            ->get(route('admin.members.edit', ['member' => $this->secondOwner->id]))
            ->assertOk()
            ->assertDontSee('action="'.$destroy.'"', false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function member(array $attributes): Member
    {
        return Member::factory()->create(array_merge([
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'status' => 1,
        ], $attributes));
    }
}
