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

namespace Tests\Feature\Admin\Settings\Themes;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\CheckMenuAccess;
use App\Http\Middleware\CheckMenuEdit;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * Uploading a theme ZIP from the add screen (dixlase-core#1533).
 *
 * The form's file input and the upload request used to carry different
 * field names, so every upload was refused by validation. These tests
 * never let an archive reach themes/: the archive they send is one the
 * extractor rejects before writing anything, which still proves that the
 * request got past validation and into the controller.
 */
class ThemeZipUploadTest extends TestCase
{
    use BypassesRecentAuthentication;
    use RefreshDatabase;

    private Member $admin;

    private string $workDir;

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

        $this->admin = Member::create([
            'account_name' => 'testadmin',
            'display_name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
        ]);

        $this->workDir = storage_path('framework/testing/theme-zip-upload-'.uniqid());
        File::ensureDirectoryExists($this->workDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDir);
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_add_screen_sends_the_file_in_the_field_the_upload_validates(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.settings.themes.add'));

        $response->assertOk();
        $response->assertSee('name="theme_file"', false);
    }

    public function test_upload_accepts_a_zip_in_the_add_screens_field(): void
    {
        // Two top-level directories: the extractor refuses it before
        // writing anything, so nothing lands in themes/.
        $zipPath = $this->workDir.'/two-roots.zip';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($zipPath, \ZipArchive::CREATE) === true);
        $zip->addFromString('first/theme.json', '{}');
        $zip->addFromString('second/theme.json', '{}');
        $zip->close();

        $file = new UploadedFile($zipPath, 'two-roots.zip', 'application/zip', null, true);

        $response = $this->actingAs($this->admin, 'member')
            ->from(route('admin.settings.themes.add'))
            ->post(route('admin.settings.themes.upload'), ['theme_file' => $file]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.settings.themes.add'));
        $response->assertSessionHas('error', __('admin/settings/themes/add.messages.no_valid_directory'));
    }

    public function test_upload_requires_a_file(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->from(route('admin.settings.themes.add'))
            ->post(route('admin.settings.themes.upload'), []);

        $response->assertSessionHasErrors('theme_file');
    }

    public function test_upload_refuses_a_file_over_the_upload_limit(): void
    {
        $limitKb = (int) floor($this->phpSizeToBytes((string) ini_get('upload_max_filesize')) / 1024);

        $file = UploadedFile::fake()->create('large.zip', $limitKb + 1, 'application/zip');

        $response = $this->actingAs($this->admin, 'member')
            ->from(route('admin.settings.themes.add'))
            ->post(route('admin.settings.themes.upload'), ['theme_file' => $file]);

        $response->assertSessionHasErrors('theme_file');
    }

    private function phpSizeToBytes(string $size): int
    {
        $unit = strtolower(substr($size, -1));
        $value = (int) substr($size, 0, -1);

        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => (int) $size,
        };
    }
}
