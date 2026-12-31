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

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * The dashboard and the admin bar offer only links the member can open
 * (#1233). The menu-access middleware stays on, so a link to a screen the
 * role may not open answers 403 here as it does on a site.
 */
class DashboardLinksFollowPermissionsTest extends TestCase
{
    use BypassesRecentAuthentication;
    use RefreshDatabase;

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
        View::addNamespace('admin', [resource_path("views/{$adminTheme}")]);

        SiteSetting::setValue('site_name', 'Test Site');
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_no_dashboard_link_leads_admin_or_editor_into_a_403(): void
    {
        foreach ([MemberRole::ADMIN, MemberRole::EDITOR] as $role) {
            $this->actingAs($this->member($role), 'member');

            $forbidden = [];
            foreach ($this->adminLinks() as $link) {
                if ($this->get($link)->getStatusCode() === 403) {
                    $forbidden[] = $link;
                }
            }

            $this->assertSame([], $forbidden, $role->name.' is offered links it cannot open');
        }
    }

    public function test_the_super_admin_keeps_every_link(): void
    {
        $this->actingAs($this->member(MemberRole::SUPER_ADMIN), 'member');

        $response = $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('canOpenUpdates', true)
            ->assertViewHas('canOpenPlugins', true);

        $links = $this->adminLinks();
        $this->assertContains(route('admin.settings.plugins.add'), $links);
        $this->assertContains(route('admin.settings.plugins.index'), $links);
        $this->assertContains(route('admin.settings.security.environment'), $links);
        $this->assertSame(
            ['two_fa' => true, 'plugins' => true, 'theme' => true, 'front' => true],
            $response->viewData('gettingStarted')['steps'],
        );
    }

    public function test_the_update_notice_does_not_link_an_admin_to_the_update_page(): void
    {
        $this->actingAs($this->member(MemberRole::ADMIN), 'member');

        $this->get(route('admin.dashboard'))->assertViewHas('canOpenUpdates', false);

        $html = view('admin.dashboard._updates-notice', [
            'updates' => ['total' => 1, 'core' => 1, 'plugins' => 0, 'themes' => 0],
            'canOpenUpdates' => false,
        ])->render();

        $this->assertStringNotContainsString(route('admin.settings.systems.updates.index'), $html);
    }

    public function test_getting_started_completes_on_the_steps_the_member_is_offered(): void
    {
        $admin = $this->member(MemberRole::ADMIN);
        $admin->forceFill(['getting_started_visited' => ['two_fa', 'front']])->save();
        $this->actingAs($admin->fresh(), 'member');

        $gettingStarted = $this->get(route('admin.dashboard'))->viewData('gettingStarted');

        $this->assertFalse($gettingStarted['steps']['plugins']);
        $this->assertFalse($gettingStarted['steps']['theme']);
        $this->assertTrue($gettingStarted['allCompleted']);
    }

    public function test_getting_started_dismisses_itself_once_the_offered_steps_are_visited(): void
    {
        $admin = $this->member(MemberRole::ADMIN);
        $this->actingAs($admin, 'member');

        $offered = array_keys(array_filter(
            $this->get(route('admin.dashboard'))->viewData('gettingStarted')['steps']
        ));
        $this->assertNotSame(['two_fa', 'plugins', 'theme', 'front'], $offered);

        $responses = [];
        foreach ($offered as $step) {
            $responses[] = $this->postJson(route('admin.dashboard.visit-getting-started'), ['step' => $step])->assertOk();
        }

        end($responses)->assertJson(['allCompleted' => true]);
        $this->assertTrue((bool) $admin->fresh()->getting_started_dismissed);
    }

    public function test_getting_started_stays_until_every_offered_step_is_visited(): void
    {
        $superAdmin = $this->member(MemberRole::SUPER_ADMIN);
        $this->actingAs($superAdmin, 'member');

        foreach (['two_fa', 'plugins', 'theme'] as $step) {
            $this->postJson(route('admin.dashboard.visit-getting-started'), ['step' => $step])->assertOk();
        }
        $this->assertFalse((bool) $superAdmin->fresh()->getting_started_dismissed);

        $this->postJson(route('admin.dashboard.visit-getting-started'), ['step' => 'front'])
            ->assertOk()
            ->assertJson(['allCompleted' => true]);
        $this->assertTrue((bool) $superAdmin->fresh()->getting_started_dismissed);
    }

    public function test_the_dashboard_has_a_single_h1(): void
    {
        $this->actingAs($this->member(MemberRole::SUPER_ADMIN), 'member');

        $html = (string) $this->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('#<h1[\s>]#i', $html));
    }

    /**
     * Every link into the admin that the dashboard page offers.
     *
     * @return list<string>
     */
    private function adminLinks(): array
    {
        $html = (string) $this->get(route('admin.dashboard'))->assertOk()->getContent();
        $prefix = url('/'.config('admin.admin_url', 'admin'));
        preg_match_all('#href="('.preg_quote($prefix, '#').'[^"\#?]*)"#', $html, $matches);

        return array_values(array_unique($matches[1]));
    }

    private function member(MemberRole $role): Member
    {
        return Member::create([
            'account_name' => 'member'.$role->value,
            'display_name' => 'Member',
            'email' => 'member'.$role->value.'@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
            'status' => MemberStatus::Active,
        ])->fresh();
    }
}
