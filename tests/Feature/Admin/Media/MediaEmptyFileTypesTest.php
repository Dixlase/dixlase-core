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

namespace Tests\Feature\Admin\Media;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\CheckMenuAccess;
use App\Http\Middleware\CheckMenuEdit;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Media;
use App\Models\MediaSetting;
use App\Models\Member;
use App\Models\SiteSetting;
use App\Services\Media\MediaUploadLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * With every file type switched off, nothing can be uploaded, and the upload
 * screen says so (Dixlase/dixlase-core#1506).
 */
class MediaEmptyFileTypesTest extends TestCase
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

        // What the settings screen stores when every type is switched off
        MediaSetting::updateOrCreate(
            ['name' => 'allowed_file_types'],
            ['value' => json_encode([])]
        );

        $this->admin = Member::create([
            'account_name' => 'testadmin',
            'display_name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
        ]);

        Storage::fake(config('admin.files.storageDisk', 'public'));
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_an_empty_list_allows_no_file_type(): void
    {
        $this->assertSame([], app(MediaUploadLimits::class)->allowedFileTypes());
    }

    public function test_the_defaults_apply_only_when_the_setting_was_never_stored(): void
    {
        MediaSetting::where('name', 'allowed_file_types')->delete();

        $this->assertSame(MediaUploadLimits::DEFAULT_FILE_TYPES, app(MediaUploadLimits::class)->allowedFileTypes());
    }

    public function test_a_pdf_is_refused_when_every_type_is_off(): void
    {
        $file = UploadedFile::fake()->create('report.pdf', 10, 'application/pdf');

        $response = $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.media.store'), ['files' => [$file]]);

        $response->assertStatus(422);
        $response->assertJsonFragment([
            __('http/requests/admin/media/admin_media_store_request.no_file_types_allowed'),
        ]);
        $this->assertSame(0, Media::count());
    }

    public function test_an_image_is_refused_when_every_type_is_off(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 64, 64);

        $response = $this->actingAs($this->admin, 'member')
            ->post(route('admin.media.store'), ['file' => $file]);

        $response->assertSessionHasErrors('file');
        $this->assertSame(0, Media::count());
    }

    public function test_the_upload_screen_says_nothing_can_be_uploaded(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.media.upload'));

        $response->assertOk();
        $response->assertSee(__('admin/media/upload.no_file_types_allowed'));
    }
}
