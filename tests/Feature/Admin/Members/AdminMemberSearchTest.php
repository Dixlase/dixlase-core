<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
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

declare(strict_types=1);

namespace Tests\Feature\Admin\Members;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\CheckMenuAccess;
use App\Http\Middleware\CheckMenuEdit;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Regression coverage for the member list search / filter query.
 *
 * Production (dixlase.org) returned a 500 on any keyword search because the
 * query referenced a `name` column that dls_members does not have, and a
 * submitted "all" status ('' from the <select>) was applied verbatim as
 * `status = ''`, which would have hidden every member even once the column
 * was fixed.
 */
class AdminMemberSearchTest extends TestCase
{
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

        $this->admin = $this->member([
            'account_name' => 'testadmin',
            'display_name' => 'Test Admin',
            'email' => 'admin@example.com',
            'role' => MemberRole::SUPER_ADMIN,
        ]);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_keyword_matches_display_name_and_account_name(): void
    {
        $this->member([
            'account_name' => 'kassy',
            'display_name' => 'かっしー',
            'email' => 'kassy@example.com',
        ]);
        $this->member([
            'account_name' => 'someone',
            'display_name' => 'Someone Else',
            'email' => 'someone@example.com',
        ]);

        // Japanese display name — the exact production repro.
        $this->search(['search' => 'かっしー', 'status' => ''])
            ->assertOk()
            ->assertSee('kassy@example.com')
            ->assertDontSee('someone@example.com');

        // Login handle (account_name) is searchable too.
        $this->search(['search' => 'someo', 'status' => ''])
            ->assertOk()
            ->assertSee('someone@example.com')
            ->assertDontSee('kassy@example.com');
    }

    public function test_status_all_returns_active_and_inactive_members(): void
    {
        $this->member([
            'account_name' => 'onduty',
            'display_name' => 'On Duty',
            'email' => 'onduty@example.com',
        ]);
        $this->member([
            'account_name' => 'retired',
            'display_name' => 'Retired',
            'email' => 'retired@example.com',
            'status' => MemberStatus::Inactive,
        ]);

        // '' is what the "all" option submits: it must not become status = ''.
        $this->search(['status' => ''])
            ->assertOk()
            ->assertSee('onduty@example.com')
            ->assertSee('retired@example.com');

        // A concrete status still filters.
        $this->search(['status' => '0'])
            ->assertOk()
            ->assertSee('retired@example.com')
            ->assertDontSee('onduty@example.com');

        // A keyword combined with "all" must span both statuses.
        $this->search(['search' => 'example.com', 'status' => ''])
            ->assertOk()
            ->assertSee('onduty@example.com')
            ->assertSee('retired@example.com');
    }

    public function test_numeric_keyword_matches_the_member_id(): void
    {
        $target = $this->member([
            'account_name' => 'target',
            'display_name' => 'Target Person',
            'email' => 'target@example.org',
        ]);
        $this->member([
            'account_name' => 'bystander',
            'display_name' => 'Bystander',
            'email' => 'bystander@example.org',
        ]);

        $this->search(['search' => (string) $target->id, 'status' => ''])
            ->assertOk()
            ->assertSee('target@example.org')
            ->assertDontSee('bystander@example.org');
    }

    public function test_filter_selects_show_the_filter_in_effect(): void
    {
        // First load: the list is limited to active members, and the status
        // select says so (issue #1475)
        $html = $this->actingAs($this->admin, 'member')
            ->get(route('admin.members.index'))
            ->assertOk()
            ->getContent();
        $this->assertSame('1', $this->selectedValue($html, 'status'));

        // A chosen role and status stay selected after the search
        $html = $this->search(['role' => (string) MemberRole::EDITOR->value, 'status' => '0'])
            ->assertOk()
            ->getContent();
        $this->assertSame((string) MemberRole::EDITOR->value, $this->selectedValue($html, 'role'));
        $this->assertSame('0', $this->selectedValue($html, 'status'));
    }

    public function test_role_filter_options_carry_the_role_values(): void
    {
        // The options used to be renumbered 0..4, so choosing a role filtered
        // by the wrong value (issue #1475)
        $this->member([
            'account_name' => 'editorone',
            'display_name' => 'Editor One',
            'email' => 'editor@example.com',
            'role' => MemberRole::EDITOR,
        ]);
        $this->member([
            'account_name' => 'plainadmin',
            'display_name' => 'Plain Admin',
            'email' => 'plain@example.com',
        ]);

        $html = $this->search(['status' => ''])->assertOk()->getContent();
        $this->assertStringContainsString('<option value="'.MemberRole::EDITOR->value.'"', $html);

        $this->search(['role' => (string) MemberRole::EDITOR->value, 'status' => ''])
            ->assertOk()
            ->assertSee('editor@example.com')
            ->assertDontSee('plain@example.com');
    }

    /**
     * Value of the selected option of the <select> with the given id
     */
    private function selectedValue(string $html, string $id): ?string
    {
        if (! preg_match('/<select[^>]*\bid="'.preg_quote($id, '/').'".*?<\/select>/s', $html, $select)) {
            return null;
        }

        return preg_match('/<option value="([^"]*)"\s+selected/', $select[0], $option) ? $option[1] : null;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function search(array $query): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin, 'member')
            ->get(route('admin.members.index', $query));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function member(array $attributes): Member
    {
        return Member::create(array_merge([
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::ADMIN,
            'status' => MemberStatus::Active,
        ], $attributes));
    }
}
