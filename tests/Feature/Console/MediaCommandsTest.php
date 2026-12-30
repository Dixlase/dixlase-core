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

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\AuditLog;
use App\Models\Media;
use App\Models\MediaTag;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The dls:media:list / show / update / delete commands (#1402).
 */
class MediaCommandsTest extends TestCase
{
    use RefreshDatabase;

    private Member $admin;

    protected function setUp(): void
    {
        parent::setUp();

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        config()->set('app.installed', true);

        Storage::fake((string) config('admin.files.storageDisk', 'public'));

        $this->admin = $this->member('admin', MemberRole::SUPER_ADMIN);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_list_gives_the_newest_files_first_as_json(): void
    {
        // The factory picks a random date, so both are set here
        $old = $this->media('old.jpg');
        $old->forceFill(['created_at' => now()->subDay()])->save();
        $new = $this->media('new.jpg');
        $new->forceFill(['created_at' => now()])->save();

        Artisan::call('dls:media:list', ['--json' => true]);
        $out = json_decode(Artisan::output(), true);

        $this->assertSame(2, $out['total']);
        $this->assertSame([$new->id, $old->id], array_column($out['files'], 'id'));
        $this->assertSame('/storage/media/new.jpg', $out['files'][0]['path']);
    }

    public function test_list_filters_by_tag_search_and_limit(): void
    {
        $tag = MediaTag::create(['name' => 'Blog']);
        $tagged = $this->media('cover.jpg');
        $tagged->tags()->attach($tag);
        $this->media('logo.png');

        Artisan::call('dls:media:list', ['--tag' => 'Blog', '--json' => true]);
        $this->assertSame([$tagged->id], array_column(json_decode(Artisan::output(), true)['files'], 'id'));

        Artisan::call('dls:media:list', ['--untagged' => true, '--json' => true]);
        $this->assertCount(1, json_decode(Artisan::output(), true)['files']);

        Artisan::call('dls:media:list', ['--search' => 'logo', '--json' => true]);
        $this->assertSame('logo.png', json_decode(Artisan::output(), true)['files'][0]['name']);

        Artisan::call('dls:media:list', ['--limit' => 1, '--json' => true]);
        $out = json_decode(Artisan::output(), true);
        $this->assertSame(2, $out['total']);
        $this->assertCount(1, $out['files']);
    }

    public function test_list_with_an_unknown_tag_fails(): void
    {
        $this->artisan('dls:media:list', ['--tag' => 'Nope'])->assertFailed();
    }

    public function test_show_takes_an_id_or_a_public_path(): void
    {
        $media = $this->media('photo.jpg', ['alt_text' => 'A photo']);

        Artisan::call('dls:media:show', ['media' => (string) $media->id, '--json' => true]);
        $this->assertSame('A photo', json_decode(Artisan::output(), true)['alt_text']);

        Artisan::call('dls:media:show', ['media' => '/storage/media/photo.jpg', '--json' => true]);
        $this->assertSame($media->id, json_decode(Artisan::output(), true)['id']);

        $this->artisan('dls:media:show', ['media' => '999'])->assertFailed();
    }

    public function test_update_changes_only_the_fields_given_and_records_it(): void
    {
        $media = $this->media('photo.jpg', ['caption' => 'Old caption', 'description' => 'Kept']);

        $this->artisan('dls:media:update', ['media' => (string) $media->id, '--as' => 'admin@example.com', '--caption' => 'New caption', '--alt' => 'A photo'])
            ->assertSuccessful();

        $media->refresh();
        $this->assertSame('New caption', $media->caption);
        $this->assertSame('A photo', $media->alt_text);
        $this->assertSame('Kept', $media->description);
        $log = AuditLog::where('action', 'media.updated')->sole();
        $this->assertSame($this->admin->id, (int) $log->actor_id);
    }

    public function test_update_with_an_empty_value_clears_the_field(): void
    {
        $media = $this->media('photo.jpg', ['caption' => 'Old caption']);

        $this->artisan('dls:media:update', ['media' => (string) $media->id, '--as' => (string) $this->admin->id, '--caption' => ''])
            ->assertSuccessful();

        $this->assertNull($media->refresh()->caption);
    }

    public function test_update_dry_run_and_bad_input_change_nothing(): void
    {
        $media = $this->media('photo.jpg', ['caption' => 'Old caption']);

        $this->artisan('dls:media:update', ['media' => (string) $media->id, '--as' => 'admin@example.com', '--caption' => 'New', '--dry-run' => true])
            ->assertSuccessful();
        $this->artisan('dls:media:update', ['media' => (string) $media->id, '--as' => 'admin@example.com'])
            ->assertFailed();
        $this->artisan('dls:media:update', ['media' => (string) $media->id, '--as' => 'admin@example.com', '--caption' => str_repeat('a', 256)])
            ->assertFailed();

        $this->assertSame('Old caption', $media->refresh()->caption);
        $this->assertSame(0, AuditLog::where('action', 'media.updated')->count());
    }

    public function test_update_needs_a_member_who_may_upload(): void
    {
        $this->member('reader', MemberRole::GUEST);
        $media = $this->media('photo.jpg');

        $this->artisan('dls:media:update', ['media' => (string) $media->id, '--as' => 'reader@example.com', '--caption' => 'New'])
            ->assertFailed();

        $this->assertNull($media->refresh()->caption);
    }

    public function test_delete_asks_first_and_stops_on_no(): void
    {
        $media = $this->media('photo.jpg');

        $this->artisan('dls:media:delete', ['media' => [(string) $media->id], '--as' => 'admin@example.com'])
            ->expectsConfirmation(__('admin/media/media_command.confirm_delete', ['count' => 1]), 'no')
            ->assertFailed();

        $this->assertTrue(Media::whereKey($media->id)->exists());
    }

    public function test_delete_with_force_removes_the_record_and_the_stored_file(): void
    {
        $media = $this->media('photo.jpg');
        $disk = Storage::disk((string) config('admin.files.storageDisk', 'public'));
        $disk->put('media/photo.jpg', 'image');

        $this->artisan('dls:media:delete', ['media' => ['/storage/media/photo.jpg'], '--as' => 'admin@example.com', '--force' => true])
            ->assertSuccessful();

        $this->assertFalse(Media::whereKey($media->id)->exists());
        $disk->assertMissing('media/photo.jpg');
        $this->assertSame(1, AuditLog::where('action', 'media.deleted')->count());
    }

    public function test_delete_dry_run_and_an_unknown_file_delete_nothing(): void
    {
        $media = $this->media('photo.jpg');

        $this->artisan('dls:media:delete', ['media' => [(string) $media->id], '--as' => 'admin@example.com', '--dry-run' => true])
            ->assertSuccessful();
        $this->artisan('dls:media:delete', ['media' => [(string) $media->id, '999'], '--as' => 'admin@example.com', '--force' => true])
            ->assertFailed();

        $this->assertTrue(Media::whereKey($media->id)->exists());
        $this->assertSame(0, AuditLog::where('action', 'media.deleted')->count());
    }

    public function test_delete_needs_a_member_who_may_delete_media(): void
    {
        $this->member('writer', MemberRole::CONTRIBUTOR);
        $media = $this->media('photo.jpg');

        $this->artisan('dls:media:delete', ['media' => [(string) $media->id], '--as' => 'writer@example.com', '--force' => true])
            ->expectsOutputToContain(__('admin/media/media_command.not_allowed_delete', ['member' => 'writer@example.com']))
            ->assertFailed();

        $this->assertTrue(Media::whereKey($media->id)->exists());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function media(string $path, array $attributes = []): Media
    {
        return Media::factory()->create(['uploaded_by' => $this->admin->id, 'path' => $path, 'name' => basename($path)] + $attributes);
    }

    private function member(string $name, MemberRole $role, MemberStatus $status = MemberStatus::Active): Member
    {
        return Member::create([
            'account_name' => $name,
            'display_name' => ucfirst($name),
            'email' => $name.'@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
            'status' => $status,
        ]);
    }
}
