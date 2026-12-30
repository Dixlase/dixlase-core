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

namespace Tests\Feature\Console\Backup;

use App\Models\AuditLog;
use App\Models\BackupRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * dls:backup:delete and dls:backup:note (#1426).
 */
class BackupDeleteNoteCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/backup-delete-'.uniqid());
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_delete_asks_first_then_removes_the_archive_and_records_it(): void
    {
        $backup = $this->backup('one.zip');

        $this->artisan('dls:backup:delete', ['id' => [(string) $backup->id]])
            ->expectsConfirmation('Delete 1 backup(s)? The archives cannot be recovered.', 'no')
            ->assertFailed();
        $this->assertFileExists($backup->file_path);

        $this->assertSame(0, Artisan::call('dls:backup:delete', ['id' => [(string) $backup->id], '--dry-run' => true]));
        $this->assertFileExists($backup->file_path);

        $this->assertSame(0, Artisan::call('dls:backup:delete', ['id' => [(string) $backup->id], '--force' => true, '--json' => true]));
        $this->assertSame([$backup->id], json_decode(Artisan::output(), true)['deleted']);
        $this->assertFileDoesNotExist($backup->file_path);
        $this->assertSame(BackupRecord::STATUS_DELETED, $backup->fresh()->status);
        $this->assertTrue(AuditLog::where('action', AuditLog::ACTION_BACKUP_DELETED)->exists());
    }

    public function test_one_unknown_id_deletes_nothing(): void
    {
        $backup = $this->backup('two.zip');

        $this->assertSame(1, Artisan::call('dls:backup:delete', ['id' => [(string) $backup->id, '999'], '--force' => true]));
        $this->assertFileExists($backup->file_path);
        $this->assertSame(BackupRecord::STATUS_COMPLETED, $backup->fresh()->status);
    }

    public function test_note_is_set_shown_and_cleared(): void
    {
        $backup = $this->backup('three.zip');

        $this->assertSame(0, Artisan::call('dls:backup:note', ['id' => (string) $backup->id, 'note' => 'Before the upgrade']));
        $this->assertSame('Before the upgrade', $backup->fresh()->note);

        Artisan::call('dls:backup:note', ['id' => (string) $backup->id]);
        $this->assertSame('Before the upgrade', trim(Artisan::output()));

        $this->assertSame(1, Artisan::call('dls:backup:note', ['id' => (string) $backup->id, 'note' => str_repeat('x', 2001)]));
        $this->assertSame('Before the upgrade', $backup->fresh()->note);

        $this->assertSame(0, Artisan::call('dls:backup:note', ['id' => (string) $backup->id, '--clear' => true]));
        $this->assertNull($backup->fresh()->note);

        $this->assertSame(1, Artisan::call('dls:backup:note', ['id' => '999', 'note' => 'x']));
    }

    private function backup(string $name): BackupRecord
    {
        $path = $this->dir.'/'.$name;
        file_put_contents($path, 'archive');

        return BackupRecord::create([
            'plugin_slug' => 'dixlase-backup', 'type' => BackupRecord::TYPE_FULL, 'targets' => ['database'],
            'file_path' => $path, 'file_name' => $name, 'file_size' => 7,
            'is_encrypted' => false, 'verification_status' => BackupRecord::VERIFICATION_UNCHECKED,
            'status' => BackupRecord::STATUS_COMPLETED,
        ]);
    }
}
