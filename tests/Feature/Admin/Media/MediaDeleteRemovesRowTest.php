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
use App\Models\MediaTag;
use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Deleting a file removes its row and tag links, and the rows earlier
 * versions left soft-deleted are purged by a migration (#1509).
 */
class MediaDeleteRemovesRowTest extends TestCase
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

    private function makeMedia(string $name): Media
    {
        $disk = config('admin.files.storageDisk', 'public');
        $mediaPath = config('admin.files.mediaPath', 'media');
        Storage::disk($disk)->put("{$mediaPath}/{$name}", 'stub');

        return Media::create([
            'name' => $name,
            'path' => $name,
            'type' => 'image/jpeg',
            'file_size' => 4,
            'uploaded_by' => $this->admin->id,
        ]);
    }

    public function test_single_delete_removes_the_row_its_tag_links_and_the_file(): void
    {
        $disk = config('admin.files.storageDisk', 'public');
        $mediaPath = config('admin.files.mediaPath', 'media');
        $media = $this->makeMedia('gone.jpg');
        $tag = MediaTag::create(['name' => 'blog']);
        $media->tags()->attach($tag->id);

        $response = $this->actingAs($this->admin, 'member')
            ->delete(route('admin.media.delete', $media->id));

        $response->assertRedirect(route('admin.media.index'));
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        $this->assertDatabaseMissing('media_media_tag', ['media_id' => $media->id]);
        $this->assertDatabaseHas('media_tags', ['id' => $tag->id]);
        Storage::disk($disk)->assertMissing("{$mediaPath}/gone.jpg");
    }

    public function test_bulk_delete_removes_the_tag_links(): void
    {
        $media = $this->makeMedia('tagged.jpg');
        $tag = MediaTag::create(['name' => 'ogp']);
        $media->tags()->attach($tag->id);

        $this->actingAs($this->admin, 'member')
            ->post(route('admin.media.bulk-delete'), ['ids' => [$media->id]]);

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        $this->assertDatabaseMissing('media_media_tag', ['media_id' => $media->id]);
    }

    public function test_migration_purges_rows_left_soft_deleted(): void
    {
        $kept = $this->makeMedia('kept.jpg');
        $trashed = $this->makeMedia('trashed.jpg');
        $tag = MediaTag::create(['name' => 'blog']);
        $kept->tags()->attach($tag->id);
        $trashed->tags()->attach($tag->id);

        // What earlier versions left behind: the row soft-deleted, its links kept.
        $trashed->delete();
        $this->assertSoftDeleted('media', ['id' => $trashed->id]);

        $migration = require database_path('migrations/0001_01_01_000064_purge_soft_deleted_media_rows.php');
        $migration->up();

        $this->assertDatabaseMissing('media', ['id' => $trashed->id]);
        $this->assertSame(0, DB::table('media_media_tag')->where('media_id', $trashed->id)->count());
        $this->assertDatabaseHas('media', ['id' => $kept->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('media_media_tag', ['media_id' => $kept->id, 'media_tag_id' => $tag->id]);
    }
}
