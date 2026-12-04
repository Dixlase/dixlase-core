<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

namespace Tests\Feature\Admin;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\CheckMenuAccess;
use App\Http\Middleware\CheckMenuEdit;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * An extension can add one sidebar section per record it stores: the items
 * link to a route with parameters (`route_params`), and the sections share
 * one permission (`permission_key`) (#1172).
 */
class AdminSidebarRouteParamsTest extends TestCase
{
    use RefreshDatabase;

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

        // A page keyed by a record. It renders the dashboard, which is
        // enough to read the sidebar on it.
        Route::middleware(['web', 'auth:member'])
            ->get('/sidebar-test/things/{thing}', [AdminDashboardController::class, 'index'])
            ->name('sidebar-test::admin.things.index');
        Route::getRoutes()->refreshNameLookups();
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';

        parent::tearDown();
    }

    private function member(MemberRole $role): Member
    {
        return Member::create([
            'account_name' => 'sidebar'.$role->name,
            'display_name' => 'Sidebar '.$role->name,
            'email' => strtolower($role->name).'-sidebar@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
            'status' => MemberStatus::Active,
        ]);
    }

    /**
     * Two sections, one per record, both linking to the same route.
     */
    private function addSections(?string $permissionKey = null): void
    {
        foreach (['news' => 'News', 'works' => 'Works'] as $thing => $label) {
            $section = [
                'text' => $label.' section',
                'icon' => 'fas fa-fw fa-list',
                'children' => [
                    'index' => [
                        'text' => $label.' list',
                        'icon' => 'fas fa-fw fa-list',
                        'route' => 'sidebar-test::admin.things.index',
                        'route_params' => ['thing' => $thing],
                    ],
                ],
            ];

            if ($permissionKey !== null) {
                $section['permission_key'] = $permissionKey;
            }

            config(["admin.navigation.sidebar-test-{$thing}" => $section]);
        }
    }

    public function test_each_item_links_to_its_own_record(): void
    {
        $this->addSections();

        $html = $this->actingAs($this->member(MemberRole::SUPER_ADMIN), 'member')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('href="'.route('sidebar-test::admin.things.index', ['thing' => 'news']).'"', $html);
        $this->assertStringContainsString('href="'.route('sidebar-test::admin.things.index', ['thing' => 'works']).'"', $html);
    }

    public function test_only_the_item_for_the_record_on_screen_is_current(): void
    {
        $this->addSections();

        $html = $this->actingAs($this->member(MemberRole::SUPER_ADMIN), 'member')
            ->get(route('sidebar-test::admin.things.index', ['thing' => 'works']))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression($this->linkPattern('works', 'font-bold'), $html);
        $this->assertDoesNotMatchRegularExpression($this->linkPattern('news', 'font-bold'), $html);
        $this->assertMatchesRegularExpression('/x-data="\{ open_sidebar_test_works : true \}"/', $html);
        $this->assertMatchesRegularExpression('/x-data="\{ open_sidebar_test_news : false \}"/', $html);
    }

    public function test_sections_without_a_permission_entry_stay_hidden(): void
    {
        $this->addSections();

        $html = $this->actingAs($this->member(MemberRole::EDITOR), 'member')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('News list', $html);
        $this->assertStringNotContainsString('Works list', $html);
    }

    public function test_sections_naming_a_shared_permission_key_follow_it(): void
    {
        // Profile pages are open to every member, so a section that names
        // the profile key is shown to an editor; the same sections without
        // it are not (see above).
        $this->addSections('profile');

        $html = $this->actingAs($this->member(MemberRole::EDITOR), 'member')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('News list', $html);
        $this->assertStringContainsString('Works list', $html);
    }

    private function linkPattern(string $thing, string $class): string
    {
        $href = preg_quote(route('sidebar-test::admin.things.index', ['thing' => $thing]), '/');

        return '/<a href="'.$href.'"\s+class="[^"]*\b'.preg_quote($class, '/').'\b/';
    }
}
