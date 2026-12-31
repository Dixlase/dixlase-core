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

namespace Tests\Feature\Admin\Media;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The sidebar's media tag item is shown to every role that can use the
 * media list (#1501).
 */
class MediaTagsMenuItemTest extends TestCase
{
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
        $customFilesDir = base_path(config('custom.custom_files_dir', 'custom'));
        View::addNamespace('admin', [
            base_path("{$customFilesDir}/resources/views/{$adminTheme}"),
            resource_path("views/{$adminTheme}"),
        ]);

        SiteSetting::setValue('site_name', 'Test Site');
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';

        parent::tearDown();
    }

    /**
     * @return array<string, array{MemberRole}>
     */
    public static function mediaListRoles(): array
    {
        return [
            'admin' => [MemberRole::ADMIN],
            'editor' => [MemberRole::EDITOR],
            'contributor' => [MemberRole::CONTRIBUTOR],
        ];
    }

    #[DataProvider('mediaListRoles')]
    public function test_roles_that_can_use_the_media_list_see_the_tag_item(MemberRole $role): void
    {
        $member = Member::create([
            'account_name' => 'tags'.$role->name,
            'display_name' => 'Tags '.$role->name,
            'email' => strtolower($role->name).'-tags@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
            'status' => MemberStatus::Active,
        ]);

        $html = $this->actingAs($member, 'member')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();

        // The dashboard is read, not the media list, because the media list
        // links to the tag page from its own toolbar as well.
        $this->assertStringContainsString('href="'.route('admin.media.upload').'"', $html);
        $this->assertStringContainsString('href="'.route('admin.media.tags').'"', $html);

        // The tag page the item links to opens for the same role.
        $this->actingAs($member, 'member')
            ->get(route('admin.media.tags'))
            ->assertOk();
    }
}
