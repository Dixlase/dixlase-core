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
use Tests\TestCase;

/**
 * The dls:media:tag:* commands (#1293).
 */
class MediaTagCommandsTest extends TestCase
{
    use RefreshDatabase;

    private Member $admin;

    protected function setUp(): void
    {
        parent::setUp();

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        config()->set('app.installed', true);

        $this->admin = $this->member('admin', MemberRole::SUPER_ADMIN);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_list_gives_each_tag_with_its_file_count(): void
    {
        $blog = MediaTag::create(['name' => 'Blog']);
        MediaTag::create(['name' => 'Front page']);
        $blog->media()->attach([$this->media()->id, $this->media()->id]);

        Artisan::call('dls:media:tag:list', ['--json' => true]);
        $tags = json_decode(Artisan::output(), true);

        $this->assertSame([
            ['id' => $blog->id, 'name' => 'Blog', 'count' => 2],
            ['id' => MediaTag::where('name', 'Front page')->value('id'), 'name' => 'Front page', 'count' => 0],
        ], $tags);
    }

    public function test_create_makes_a_tag_and_records_it(): void
    {
        $this->artisan('dls:media:tag:create', ['name' => '  Front   page ', '--as' => 'admin@example.com'])
            ->assertSuccessful();

        $this->assertTrue(MediaTag::where('name', 'Front page')->exists());
        $log = AuditLog::where('action', 'media.tag_created')->sole();
        $this->assertSame($this->admin->id, (int) $log->actor_id);
    }

    public function test_create_refuses_a_name_already_taken(): void
    {
        MediaTag::create(['name' => 'Blog']);

        $this->artisan('dls:media:tag:create', ['name' => 'Blog', '--as' => 'admin@example.com'])
            ->expectsOutputToContain(__('admin/media/tags.error.name_taken', ['name' => 'Blog']))
            ->assertFailed();

        $this->assertSame(1, MediaTag::count());
    }

    public function test_rename_changes_the_name_and_keeps_the_files(): void
    {
        $tag = MediaTag::create(['name' => 'Blog']);
        $media = $this->media();
        $tag->media()->attach($media->id);

        $this->artisan('dls:media:tag:rename', ['tag' => 'Blog', 'name' => 'Articles', '--as' => (string) $this->admin->id])
            ->assertSuccessful();

        $this->assertSame('Articles', $tag->refresh()->name);
        $this->assertTrue($media->tags()->whereKey($tag->id)->exists());
        $this->assertSame(1, AuditLog::where('action', 'media.tag_renamed')->count());
    }

    public function test_rename_of_an_unknown_tag_fails(): void
    {
        $this->artisan('dls:media:tag:rename', ['tag' => 'Nope', 'name' => 'Other', '--as' => 'admin@example.com'])
            ->expectsOutputToContain(__('admin/media/tag_command.tag_not_found', ['tag' => 'Nope']))
            ->assertFailed();
    }

    public function test_delete_dry_run_changes_nothing(): void
    {
        $tag = MediaTag::create(['name' => 'Blog']);
        $tag->media()->attach($this->media()->id);

        $this->artisan('dls:media:tag:delete', ['tag' => 'Blog', '--as' => 'admin@example.com', '--dry-run' => true])
            ->assertSuccessful();

        $this->assertTrue(MediaTag::whereKey($tag->id)->exists());
        $this->assertSame(0, AuditLog::where('action', 'media.tag_deleted')->count());
    }

    public function test_delete_asks_first_and_stops_on_no(): void
    {
        MediaTag::create(['name' => 'Blog']);

        $this->artisan('dls:media:tag:delete', ['tag' => 'Blog', '--as' => 'admin@example.com'])
            ->expectsConfirmation(__('admin/media/tag_command.confirm_delete', ['tag' => 'Blog', 'count' => 0]), 'no')
            ->assertFailed();

        $this->assertTrue(MediaTag::where('name', 'Blog')->exists());
    }

    public function test_delete_with_force_removes_the_tag_and_keeps_the_files(): void
    {
        $tag = MediaTag::create(['name' => 'Blog']);
        $media = $this->media();
        $tag->media()->attach($media->id);

        $this->artisan('dls:media:tag:delete', ['tag' => 'Blog', '--as' => 'admin@example.com', '--force' => true])
            ->assertSuccessful();

        $this->assertFalse(MediaTag::whereKey($tag->id)->exists());
        $this->assertTrue(Media::whereKey($media->id)->exists());
        $this->assertSame(0, $media->tags()->count());
        $this->assertSame(1, AuditLog::where('action', 'media.tag_deleted')->count());
    }

    public function test_attach_takes_ids_and_public_paths_and_creates_the_tag(): void
    {
        $first = $this->media('media/first.png');
        $second = $this->media('second.png');

        $this->artisan('dls:media:tag:attach', [
            'tag' => 'Blog',
            'media' => [(string) $first->id, 'https://example.com/storage/media/second.png'],
            '--as' => 'admin@example.com',
        ])->assertSuccessful();

        $tag = MediaTag::where('name', 'Blog')->sole();
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $tag->media()->pluck('media.id')->all());
        $this->assertSame(2, AuditLog::where('action', 'media.tags_updated')->count());
    }

    public function test_attach_leaves_a_file_that_already_has_the_tag_alone(): void
    {
        $tag = MediaTag::create(['name' => 'Blog']);
        $tagged = $this->media();
        $tag->media()->attach($tagged->id);
        $other = $this->media();

        $this->artisan('dls:media:tag:attach', ['tag' => 'Blog', 'media' => [(string) $tagged->id, '/storage/'.$other->storedPath()], '--as' => 'admin@example.com'])
            ->expectsOutputToContain(__('admin/media/tag_command.attach_summary', ['tag' => 'Blog', 'changed' => 1, 'unchanged' => 1]))
            ->assertSuccessful();

        $this->assertSame(1, AuditLog::where('action', 'media.tags_updated')->count());
    }

    public function test_attach_dry_run_changes_nothing(): void
    {
        $media = $this->media();

        $this->artisan('dls:media:tag:attach', ['tag' => 'Blog', 'media' => [(string) $media->id], '--as' => 'admin@example.com', '--dry-run' => true])
            ->expectsOutputToContain(__('admin/media/tag_command.would_create', ['tag' => 'Blog']))
            ->assertSuccessful();

        $this->assertSame(0, MediaTag::count());
        $this->assertSame(0, AuditLog::where('action', 'media.tags_updated')->count());
    }

    public function test_attach_with_an_unknown_file_changes_nothing(): void
    {
        $media = $this->media();

        $this->artisan('dls:media:tag:attach', ['tag' => 'Blog', 'media' => [(string) $media->id, '/storage/media/missing.png', '99999'], '--as' => 'admin@example.com'])
            ->expectsOutputToContain(__('admin/media/tag_command.media_not_found', ['media' => '/storage/media/missing.png']))
            ->expectsOutputToContain(__('admin/media/tag_command.media_not_found', ['media' => '99999']))
            ->assertFailed();

        $this->assertSame(0, MediaTag::count());
        $this->assertSame(0, $media->tags()->count());
    }

    public function test_attach_refuses_a_path_outside_the_media_directory(): void
    {
        $this->media('media/inside.png');

        $this->artisan('dls:media:tag:attach', ['tag' => 'Blog', 'media' => ['/storage/media/../media/inside.png'], '--as' => 'admin@example.com'])
            ->assertFailed();

        $this->assertSame(0, MediaTag::count());
    }

    public function test_detach_takes_the_tag_off_and_keeps_the_tag(): void
    {
        $tag = MediaTag::create(['name' => 'Blog']);
        $first = $this->media();
        $second = $this->media();
        $tag->media()->attach([$first->id, $second->id]);

        $this->artisan('dls:media:tag:detach', ['tag' => 'Blog', 'media' => [(string) $first->id], '--as' => 'admin@example.com'])
            ->assertSuccessful();

        $this->assertSame([$second->id], $tag->media()->pluck('media.id')->all());
        $this->assertTrue(MediaTag::whereKey($tag->id)->exists());
    }

    public function test_detach_dry_run_changes_nothing(): void
    {
        $tag = MediaTag::create(['name' => 'Blog']);
        $media = $this->media();
        $tag->media()->attach($media->id);

        $this->artisan('dls:media:tag:detach', ['tag' => 'Blog', 'media' => [(string) $media->id], '--as' => 'admin@example.com', '--dry-run' => true])
            ->assertSuccessful();

        $this->assertSame(1, $media->tags()->count());
    }

    public function test_a_member_without_media_permission_is_refused_before_anything_changes(): void
    {
        $this->member('guest', MemberRole::GUEST);
        $media = $this->media();

        foreach ([['--dry-run' => true], []] as $extra) {
            $this->artisan('dls:media:tag:attach', ['tag' => 'Blog', 'media' => [(string) $media->id], '--as' => 'guest@example.com'] + $extra)
                ->expectsOutputToContain(__('admin/media/tag_command.not_allowed', ['member' => 'guest@example.com']))
                ->assertFailed();
        }

        $this->artisan('dls:media:tag:create', ['name' => 'Blog', '--as' => 'guest@example.com'])->assertFailed();
        $this->assertSame(0, MediaTag::count());
    }

    public function test_changes_need_a_known_active_member(): void
    {
        $this->member('gone', MemberRole::ADMIN, MemberStatus::Inactive);

        $this->artisan('dls:media:tag:create', ['name' => 'Blog'])
            ->expectsOutputToContain(__('admin/media/tag_command.member_required'))
            ->assertFailed();
        $this->artisan('dls:media:tag:create', ['name' => 'Blog', '--as' => 'nobody@example.com'])
            ->expectsOutputToContain(__('admin/media/tag_command.member_not_found', ['identifier' => 'nobody@example.com']))
            ->assertFailed();
        $this->artisan('dls:media:tag:create', ['name' => 'Blog', '--as' => 'gone@example.com'])
            ->expectsOutputToContain(__('admin/media/tag_command.member_inactive', ['identifier' => 'gone@example.com']))
            ->assertFailed();

        $this->assertSame(0, MediaTag::count());
    }

    private function media(?string $path = null): Media
    {
        $attributes = ['uploaded_by' => $this->admin->id];
        if ($path !== null) {
            $attributes['path'] = $path;
            $attributes['name'] = basename($path);
        }

        return Media::factory()->create($attributes);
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
