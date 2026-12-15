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

namespace Tests\Feature\Admin\Settings\Systems;

use App\Enums\MemberRole;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\RolePermissionOverride;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * The update screen is super admin only, whatever the menu permission
 * says (#1242).
 *
 * Applying a core or extension update replaces code on the server. The
 * menu key settings.systems.updates has no node in the role tree today,
 * which denies lower roles only by accident; every test below grants the
 * menu permission to ADMIN through an override first, so only the super
 * admin check stands in the way.
 */
class UpdatesSuperAdminTest extends TestCase
{
    use RefreshDatabase;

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

        foreach (['settings.systems', 'settings.systems.updates'] as $menuKey) {
            RolePermissionOverride::setCoreOverride($menuKey, MemberRole::ADMIN->value, MemberRole::ADMIN->value);
        }
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        unset($_ENV['INSTALLED']);

        parent::tearDown();
    }

    private function member(MemberRole $role): Member
    {
        return Member::factory()->create([
            'account_name' => strtolower($role->name).'x',
            'email' => strtolower($role->name).'@example.com',
            'email_verified_at' => now(),
            'role' => $role,
            'status' => 1,
        ]);
    }

    public function test_an_admin_cannot_open_the_update_screen(): void
    {
        $this->actingAs($this->member(MemberRole::ADMIN), 'member')
            ->get(route('admin.settings.systems.updates.index'))
            ->assertForbidden();
    }

    public function test_an_admin_cannot_run_any_update_action(): void
    {
        $admin = $this->member(MemberRole::ADMIN);

        foreach (['check', 'apply', 'apply-core', 'rollback-core'] as $action) {
            $this->actingAs($admin, 'member')
                ->post(route("admin.settings.systems.updates.{$action}"))
                ->assertForbidden();
        }
    }

    public function test_every_update_route_requires_the_super_admin(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'admin.settings.systems.updates.'));

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $this->assertContains(
                'role:super_admin',
                $route->gatherMiddleware(),
                "{$route->getName()} must be limited to the super administrator."
            );
        }
    }
}
