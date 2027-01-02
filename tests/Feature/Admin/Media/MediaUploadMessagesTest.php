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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * The upload screen's script shows only translated texts (#1503).
 */
class MediaUploadMessagesTest extends TestCase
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
            ['value' => json_encode(['jpg', 'png'])]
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
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    /**
     * The page hands the script every text it shows, in the current language.
     */
    public function test_upload_page_passes_translated_texts_to_the_script(): void
    {
        app()->setLocale('ja');

        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.media.upload'));

        $response->assertOk();

        $html = $response->getContent();
        $this->assertSame(1, preg_match('/data-messages="([^"]*)"/', $html, $match));

        $messages = json_decode(html_entity_decode($match[1], ENT_QUOTES), true);
        $this->assertIsArray($messages);

        $locale = app()->getLocale();
        $this->assertSame(trans('admin/media/index.success.uploaded_count', [], $locale), $messages['uploaded']);
        $this->assertSame(trans('admin/media/upload.error.upload_failed', [], $locale), $messages['failed']);
        $this->assertSame(trans('admin/media/upload.error.upload_failed_status', [], $locale), $messages['failedStatus']);
        $this->assertSame(trans('admin/media/upload.error.network', [], $locale), $messages['network']);
        $this->assertStringContainsString(':count', $messages['uploaded']);
    }

    /**
     * The file dialog offers .jpeg files when jpg is allowed (#1579).
     */
    public function test_upload_page_file_picker_accepts_jpeg_with_jpg(): void
    {
        $this->actingAs($this->admin, 'member')
            ->get(route('admin.media.upload'))
            ->assertOk()
            ->assertSee('accept=".jpg,.png,.jpeg"', false);
    }

    /**
     * Every text the script needs exists in English and Japanese.
     */
    public function test_upload_texts_exist_in_english_and_japanese(): void
    {
        foreach (['en', 'ja'] as $locale) {
            foreach (['upload_failed', 'upload_failed_status', 'network'] as $key) {
                $this->assertNotSame(
                    "admin/media/upload.error.{$key}",
                    trans("admin/media/upload.error.{$key}", [], $locale),
                    "Missing {$locale} text for {$key}"
                );
            }
        }

        $this->assertNotSame(
            trans('admin/media/upload.error.network', [], 'en'),
            trans('admin/media/upload.error.network', [], 'ja')
        );
    }

    /**
     * The script carries no English texts of its own beyond the fallbacks
     * it uses when the page passes none.
     */
    public function test_upload_script_reads_its_texts_from_the_page(): void
    {
        $script = file_get_contents(resource_path('src/admin/media/js/upload.js'));

        $this->assertStringContainsString('this.$el.dataset.messages', $script);
        $this->assertStringNotContainsString("|| 'Upload failed'", $script);
        $this->assertStringNotContainsString("|| 'Network error'", $script);
        $this->assertStringNotContainsString("' file(s) uploaded successfully.'", $script);
        $this->assertStringNotContainsString("'Upload failed (' + status", $script);
    }
}
