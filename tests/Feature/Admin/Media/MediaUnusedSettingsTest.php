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

use App\Enums\AdminMode;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Helpers\AdminModeHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\CheckMenuAccess;
use App\Http\Middleware\CheckMenuEdit;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\MediaSetting;
use App\Models\Member;
use App\Models\SiteSetting;
use Database\Seeders\MediaSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Every media setting that is stored is read somewhere (#1508):
 * max_file_size, storage_disk and generate_thumbnails are gone.
 */
class MediaUnusedSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const UNUSED = ['max_file_size', 'storage_disk', 'generate_thumbnails'];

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
        SiteSetting::setValue('admin_mode', (string) AdminMode::Advanced->value);
        AdminModeHelper::clearCache();

        $this->admin = Member::create([
            'account_name' => 'testadmin',
            'display_name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
        ]);
    }

    protected function tearDown(): void
    {
        AdminModeHelper::clearCache();
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_the_seeder_does_not_store_the_unused_settings(): void
    {
        (new MediaSettingsSeeder())->run();

        $this->assertSame(0, MediaSetting::withoutGlobalScope('belongs_to_site')->whereIn('name', self::UNUSED)->count());
        $this->assertSame(1, MediaSetting::withoutGlobalScope('belongs_to_site')->where('name', 'max_file_size_image')->count());
    }

    public function test_the_settings_screen_has_no_hidden_max_file_size_field(): void
    {
        $this->actingAs($this->admin, 'member')
            ->get(route('admin.media.settings'))
            ->assertOk()
            ->assertDontSee('name="max_file_size"', false);
    }

    public function test_saving_the_settings_does_not_store_max_file_size(): void
    {
        $this->actingAs($this->admin, 'member')
            ->post(route('admin.media.settings.update'), [
                'allowed_file_types' => ['jpg', 'png'],
                'max_file_size_image' => 10,
                'max_file_size_video' => 300,
                'max_file_size_document' => 30,
                'max_file_size_archive' => 100,
                'zip_max_compression_ratio' => 100,
                'zip_max_file_count' => 1000,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(0, MediaSetting::where('name', 'max_file_size')->count());
        $this->assertSame('10240', (string) MediaSetting::where('name', 'max_file_size_image')->value('value'));
    }

    public function test_the_migration_removes_the_rows_existing_sites_have(): void
    {
        foreach (self::UNUSED as $name) {
            MediaSetting::updateOrCreate(['name' => $name], ['value' => '1']);
        }
        MediaSetting::updateOrCreate(['name' => 'max_file_size_image'], ['value' => '10240']);

        $migration = require database_path('migrations/0001_01_01_000065_remove_unused_media_settings.php');
        $migration->up();

        $this->assertSame(0, MediaSetting::withoutGlobalScope('belongs_to_site')->whereIn('name', self::UNUSED)->count());
        $this->assertSame(1, MediaSetting::where('name', 'max_file_size_image')->count());
    }
}
