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
use App\Http\Middleware\CheckMenuAccess;
use App\Http\Middleware\CheckMenuEdit;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\MediaSetting;
use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * The upload screen shows the warnings the server gives for each file (#1504).
 */
class MediaUploadWarningsTest extends TestCase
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

        MediaSetting::updateOrCreate(
            ['name' => 'allowed_file_types'],
            ['value' => json_encode(['jpg', 'png', 'svg'])]
        );
        MediaSetting::updateOrCreate(
            ['name' => 'svg_sanitization_enabled'],
            ['value' => '1']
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

    /**
     * A sanitised SVG's warning comes back with that file's result.
     */
    public function test_each_result_carries_its_own_warnings(): void
    {
        $svg = UploadedFile::fake()->createWithContent(
            'drawing.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect width="10" height="10"/></svg>'
        );
        $png = UploadedFile::fake()->image('photo.png', 20, 20);

        $response = $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.media.store'), [
                'files' => [$svg, $png],
            ]);

        $response->assertOk();
        $response->assertJsonPath('results.0.name', 'drawing.svg');
        $response->assertJsonPath('results.0.success', true);
        $response->assertJsonPath('results.1.name', 'photo.png');
        $response->assertJsonPath('results.1.warnings', []);

        $warnings = $response->json('results.0.warnings');
        $this->assertIsArray($warnings);
        $this->assertNotEmpty($warnings);
        $this->assertStringContainsString(__('admin/media/security.svg.will_sanitize'), $warnings[0]);
    }

    /**
     * The progress list renders each queued file's warnings.
     */
    public function test_upload_page_lists_warnings_under_each_file(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.media.upload'));

        $response->assertOk();
        $response->assertSee('in item.warnings', false);

        $script = file_get_contents(resource_path('src/admin/media/js/upload.js'));
        $this->assertStringContainsString('item.warnings = this.warningsFrom(', $script);
    }
}
