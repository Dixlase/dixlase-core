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
use App\Models\Media;
use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Deleting media needs the media delete permission (editor and above), which
 * is stricter than edit access. Members without it get no delete controls,
 * and a refused delete returns to the list with a message (#1502).
 */
class MediaDeletePermissionTest extends TestCase
{
    use RefreshDatabase;

    private Member $uploader;

    private string $storageRoot;

    /**
     * What the three installed-flag sources held before this test.
     *
     * @var array<string, string|false|null>
     */
    private array $installedFlag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            CheckMenuAccess::class,
            CheckMenuEdit::class,
            EnsureEmailIsVerified::class,
        ]);

        $this->installedFlag = [
            'getenv' => getenv('INSTALLED'),
            'env' => array_key_exists('INSTALLED', $_ENV) ? (string) $_ENV['INSTALLED'] : null,
            'server' => array_key_exists('INSTALLED', $_SERVER) ? (string) $_SERVER['INSTALLED'] : null,
        ];

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        $adminTheme = config('themes.admin_theme', 'admin');
        $customFilesDir = base_path(config('custom.custom_files_dir', 'custom'));
        View::addNamespace('admin', [
            base_path("{$customFilesDir}/resources/views/{$adminTheme}"),
            resource_path("views/{$adminTheme}"),
        ]);

        SiteSetting::setValue('site_name', 'Test Site');

        $this->uploader = $this->member(MemberRole::SUPER_ADMIN);

        Storage::fake(config('admin.files.storageDisk', 'public'));

        // The preview checks the file under storage_path(); keep it out of
        // the working tree's storage
        $this->storageRoot = storage_path('framework/testing/media-delete-permission-'.uniqid());
        $this->app->useStoragePath($this->storageRoot);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storageRoot);

        if ($this->installedFlag['getenv'] === false) {
            putenv('INSTALLED');
        } else {
            putenv('INSTALLED='.$this->installedFlag['getenv']);
        }

        foreach ([['env', &$_ENV], ['server', &$_SERVER]] as [$key, &$bag]) {
            if ($this->installedFlag[$key] === null) {
                unset($bag['INSTALLED']);
            } else {
                $bag['INSTALLED'] = $this->installedFlag[$key];
            }
        }

        parent::tearDown();
    }

    public function test_a_contributor_sees_no_delete_controls_on_the_list(): void
    {
        $this->makeMedia();

        $html = $this->actingAs($this->member(MemberRole::CONTRIBUTOR), 'member')
            ->get(route('admin.media.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('action-btn--delete', $html);
        $this->assertStringNotContainsString('openBulkDeleteModal()', $html);
        $this->assertStringNotContainsString('id="bulkDeleteForm"', $html);
        $this->assertStringNotContainsString('id="deleteForm"', $html);
        // Selection mode stays for tagging
        $this->assertStringContainsString('enterSelectMode()', $html);
    }

    public function test_an_editor_sees_the_delete_controls_on_the_list(): void
    {
        $this->makeMedia();

        $html = $this->actingAs($this->member(MemberRole::EDITOR), 'member')
            ->get(route('admin.media.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('action-btn--delete', $html);
        $this->assertStringContainsString('openBulkDeleteModal()', $html);
        $this->assertStringContainsString('id="bulkDeleteForm"', $html);
        $this->assertStringContainsString('id="deleteForm"', $html);
    }

    public function test_the_file_page_shows_the_delete_button_only_to_members_who_can_delete(): void
    {
        $media = $this->makeMedia();

        $this->actingAs($this->member(MemberRole::CONTRIBUTOR), 'member')
            ->get(route('admin.media.preview', $media))
            ->assertOk()
            ->assertDontSee('id="deleteMediaForm"', false)
            ->assertDontSee("\$openModal('deleteModal')", false);

        $this->actingAs($this->member(MemberRole::EDITOR), 'member')
            ->get(route('admin.media.preview', $media))
            ->assertOk()
            ->assertSee('id="deleteMediaForm"', false)
            ->assertSee("\$openModal('deleteModal')", false);
    }

    public function test_a_refused_single_delete_returns_to_the_list_with_a_message(): void
    {
        $media = $this->makeMedia();

        $this->actingAs($this->member(MemberRole::CONTRIBUTOR), 'member')
            ->delete(route('admin.media.delete', $media))
            ->assertRedirect(route('admin.media.index'))
            ->assertSessionHas('error', __('admin/media/index.error.delete_not_allowed'));

        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);
    }

    public function test_a_refused_bulk_delete_returns_to_the_list_with_a_message(): void
    {
        $media = $this->makeMedia();

        $this->actingAs($this->member(MemberRole::CONTRIBUTOR), 'member')
            ->post(route('admin.media.bulk-delete'), ['ids' => [$media->id]])
            ->assertRedirect(route('admin.media.index'))
            ->assertSessionHas('error', __('admin/media/index.error.delete_not_allowed'))
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);
    }

    private function makeMedia(string $name = 'sample.png'): Media
    {
        $disk = config('admin.files.storageDisk', 'public');
        $mediaPath = config('admin.files.mediaPath', 'media');
        File::ensureDirectoryExists(storage_path("app/{$disk}/{$mediaPath}"));
        File::put(storage_path("app/{$disk}/{$mediaPath}/{$name}"), 'stub');
        Storage::disk($disk)->put("{$mediaPath}/{$name}", 'stub');

        return Media::create([
            'name' => $name,
            'path' => $name,
            'type' => 'image/png',
            'file_size' => 4,
            'uploaded_by' => $this->uploader->id,
        ]);
    }

    private function member(MemberRole $role): Member
    {
        return Member::firstOrCreate(
            ['account_name' => 'member-'.$role->value],
            [
                'display_name' => 'Member '.$role->value,
                'email' => 'member-'.$role->value.'@example.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'role' => $role,
                'status' => MemberStatus::Active,
            ],
        );
    }
}
