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

namespace Tests\Feature\Admin\Settings\Systems;

use App\Enums\MemberRole;
use App\Helpers\AdminModeHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * Permission::AUDIT_LOGS_EXPORT is reserved for SUPER_ADMIN, but the CSV
 * export was gated only by the menu access an ADMIN has, and the button was
 * shown to everyone who could open the log (#1469).
 */
class AuditLogExportPermissionTest extends TestCase
{
    use BypassesRecentAuthentication;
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

        DB::table('audit_logs')->insert([
            'occurred_at' => now()->subDay(),
            'category' => 'test',
            'action' => 'fixture.export',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        AdminModeHelper::clearCache();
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

    public function test_an_admin_cannot_export_the_audit_log(): void
    {
        $this->actingAs($this->member(MemberRole::ADMIN), 'member')
            ->get(route('admin.settings.systems.logs.audit.export'))
            ->assertForbidden();
    }

    public function test_a_super_admin_can_export_the_audit_log(): void
    {
        $response = $this->actingAs($this->member(MemberRole::SUPER_ADMIN), 'member')
            ->get(route('admin.settings.systems.logs.audit.export'));

        $response->assertOk();
        $this->assertStringContainsString('fixture.export', $response->streamedContent());
    }

    public function test_the_export_button_is_shown_only_to_members_who_may_export(): void
    {
        $exportUrl = route('admin.settings.systems.logs.audit.export');

        $this->actingAs($this->member(MemberRole::ADMIN), 'member')
            ->get(route('admin.settings.systems.logs.index'))
            ->assertOk()
            ->assertDontSee($exportUrl, false);

        $this->actingAs($this->member(MemberRole::SUPER_ADMIN), 'member')
            ->get(route('admin.settings.systems.logs.index'))
            ->assertOk()
            ->assertSee($exportUrl, false);
    }
}
