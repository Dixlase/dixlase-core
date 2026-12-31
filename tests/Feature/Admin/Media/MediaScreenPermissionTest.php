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
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Media;
use App\Models\MediaTag;
use App\Models\Member;
use App\Models\RolePermissionOverride;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Each media route follows the role settings of the screen it belongs to:
 * the media list for browsing, editing, deleting and tags, the upload
 * screen for uploads.
 */
class MediaScreenPermissionTest extends TestCase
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

        Storage::fake(config('admin.files.storageDisk', 'public'));

        $this->admin = Member::factory()->create([
            'account_name' => 'media-admin',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::ADMIN,
        ]);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';

        parent::tearDown();
    }

    /**
     * Leave the screen to super administrators only
     */
    private function restrictToSuperAdmin(string $menuKey): void
    {
        RolePermissionOverride::create([
            'source_type' => 'core',
            'source_id' => null,
            'menu_key' => $menuKey,
            'access_roles' => MemberRole::SUPER_ADMIN->value,
            'view_roles' => MemberRole::SUPER_ADMIN->value,
            'updated_by' => $this->admin->id,
        ]);
    }

    private function makeMedia(): Media
    {
        $disk = config('admin.files.storageDisk', 'public');
        $mediaPath = config('admin.files.mediaPath', 'media');
        Storage::disk($disk)->put("{$mediaPath}/sample.jpg", 'stub');

        return Media::create([
            'name' => 'sample.jpg',
            'path' => 'sample.jpg',
            'type' => 'image/jpeg',
            'file_size' => 4,
            'uploaded_by' => $this->admin->id,
        ]);
    }

    public function test_the_media_list_setting_covers_deleting_a_file(): void
    {
        $this->restrictToSuperAdmin('media.index');
        $media = $this->makeMedia();

        $this->actingAs($this->admin, 'member')
            ->delete(route('admin.media.delete', ['media' => $media->id]))
            ->assertForbidden();

        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);
    }

    public function test_the_media_list_setting_covers_bulk_delete(): void
    {
        $this->restrictToSuperAdmin('media.index');
        $media = $this->makeMedia();

        $this->actingAs($this->admin, 'member')
            ->post(route('admin.media.bulk-delete'), ['ids' => [$media->id]])
            ->assertForbidden();

        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);
    }

    public function test_the_media_list_setting_covers_editing_a_file(): void
    {
        $this->restrictToSuperAdmin('media.index');
        $media = $this->makeMedia();

        $this->actingAs($this->admin, 'member')
            ->put(route('admin.media.update', ['media' => $media->id]), ['alt_text' => 'changed'])
            ->assertForbidden();
    }

    public function test_the_media_list_setting_covers_tags(): void
    {
        $this->restrictToSuperAdmin('media.index');

        $this->actingAs($this->admin, 'member')
            ->post(route('admin.media.tags.store'), ['name' => 'blocked'])
            ->assertForbidden();

        $this->assertSame(0, MediaTag::query()->count());
    }

    public function test_the_media_list_setting_covers_viewing_and_downloading(): void
    {
        $this->restrictToSuperAdmin('media.index');
        $media = $this->makeMedia();

        $this->actingAs($this->admin, 'member')->get(route('admin.media.index'))->assertForbidden();
        $this->actingAs($this->admin, 'member')->get(route('admin.media.api'))->assertForbidden();
        $this->actingAs($this->admin, 'member')->get(route('admin.media.download', ['media' => $media->id]))->assertForbidden();
        $this->actingAs($this->admin, 'member')->get(route('admin.media.preview', ['media' => $media->id]))->assertForbidden();
    }

    public function test_the_upload_setting_covers_uploading(): void
    {
        $this->restrictToSuperAdmin('media.upload');

        $this->actingAs($this->admin, 'member')
            ->post(route('admin.media.store'), ['file' => UploadedFile::fake()->image('photo.jpg')])
            ->assertForbidden();

        $this->assertSame(0, Media::query()->count());
    }

    public function test_restricting_one_screen_leaves_the_other_open(): void
    {
        $this->restrictToSuperAdmin('media.upload');

        $this->actingAs($this->admin, 'member')
            ->get(route('admin.media.index'))
            ->assertOk();
    }
}
