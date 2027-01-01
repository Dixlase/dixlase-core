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

namespace Tests\Unit\Services\Backup;

use App\Contracts\Backup\BackupServiceInterface;
use App\DTO\Backup\RestoreResultDTO;
use App\Models\BackupRecord;
use App\Services\Backup\CoreBackupService;
use App\Services\Backup\CoreRestoreService;
use App\Services\Core\CoreVendorManager;
use App\Services\Verification\CoreFileVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

/**
 * A restore writes each entry to <destination>/<path inside the namespace>.
 * An archive whose entry path is absolute or climbs with `..` is refused as a
 * whole, before the safety snapshot and before any target is cleared.
 */
class CoreRestoreEntryPathTest extends TestCase
{
    use RefreshDatabase;

    private string $sandbox;

    private string $customDirRelative;

    private CoreBackupService $backupService;

    private CoreRestoreService $restoreService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sandbox = storage_path('framework/testing/restore-entry-'.uniqid());
        $this->customDirRelative = 'storage/framework/testing/'.basename($this->sandbox).'/custom';
        File::ensureDirectoryExists(base_path($this->customDirRelative));
        config(['custom.custom_files_dir' => $this->customDirRelative]);

        $verifier = new CoreFileVerificationService();
        $this->backupService = new CoreBackupService($verifier);
        $this->restoreService = new CoreRestoreService($verifier, $this->backupService, app(CoreVendorManager::class));
    }

    protected function tearDown(): void
    {
        foreach (glob(storage_path('app/private/backups').'/dixlase-backup-*.zip') ?: [] as $file) {
            @unlink($file);
        }
        File::deleteDirectory($this->sandbox);

        parent::tearDown();
    }

    /**
     * Back up the scratch custom directory, then add $extraEntry to the
     * archive next to the real file. The record's hash is cleared because
     * the archive was changed after it was written.
     */
    private function tamperedBackup(string $extraEntry): BackupRecord
    {
        File::put(base_path($this->customDirRelative).'/keep.txt', 'keep');

        $result = $this->backupService->backup([BackupServiceInterface::TARGET_CUSTOM]);
        $this->assertTrue($result->success, (string) $result->error);
        $backup = BackupRecord::findOrFail($result->backupRecordId);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($backup->file_path));
        $prefix = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_ends_with($name, '/keep.txt')) {
                $prefix = substr($name, 0, -strlen('keep.txt'));
            }
        }
        $this->assertNotNull($prefix, 'The backup should hold keep.txt');
        $zip->addFromString(str_replace('{ns}', $prefix, $extraEntry), 'escaped');
        $zip->close();

        $backup->forceFill(['hash' => null])->save();

        return $backup;
    }

    private function restore(BackupRecord $backup): RestoreResultDTO
    {
        return $this->restoreService->restore($backup, [BackupServiceInterface::TARGET_CUSTOM], [
            'skip_pre_restore_backup' => true,
            CoreRestoreService::OPTION_ALLOW_UNVERIFIED_SIGNATURE => true,
        ]);
    }

    public function test_an_entry_that_climbs_out_is_refused_and_nothing_is_touched(): void
    {
        $backup = $this->tamperedBackup('{ns}../escaped.txt');
        File::put(base_path($this->customDirRelative).'/keep.txt', 'changed after the backup');

        $result = $this->restore($backup);

        $this->assertFalse($result->success);
        $this->assertStringContainsString('unsafe path', (string) $result->error);
        $this->assertFileDoesNotExist($this->sandbox.'/escaped.txt');
        // Refused before the target was cleared or written
        $this->assertSame('changed after the backup', File::get(base_path($this->customDirRelative).'/keep.txt'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unsafeEntries(): array
    {
        return [
            'parent segment' => ['{ns}a/../../escaped.txt'],
            'current segment' => ['{ns}./escaped.txt'],
            'empty segment' => ['{ns}a//escaped.txt'],
            'absolute' => ['/tmp/escaped.txt'],
            'drive letter' => ['C:/escaped.txt'],
            'backslash' => ['{ns}..\\escaped.txt'],
        ];
    }

    #[DataProvider('unsafeEntries')]
    public function test_unsafe_entry_names_are_found(string $entry): void
    {
        $zip = $this->zipWith(['custom/ok.txt', str_replace('{ns}', 'custom/', $entry)]);

        $this->assertNotNull(CoreRestoreService::firstUnsafeEntry($zip));
    }

    public function test_ordinary_entries_and_directory_entries_are_accepted(): void
    {
        $zip = $this->zipWith(['custom/ok.txt', 'custom/tests/Unit/', 'custom/a.b/c..d.txt', 'database.sql']);

        $this->assertNull(CoreRestoreService::firstUnsafeEntry($zip));
    }

    public function test_an_ordinary_backup_still_restores(): void
    {
        File::put(base_path($this->customDirRelative).'/keep.txt', 'original');
        $result = $this->backupService->backup([BackupServiceInterface::TARGET_CUSTOM]);
        $backup = BackupRecord::findOrFail($result->backupRecordId);
        File::put(base_path($this->customDirRelative).'/keep.txt', 'changed');

        $restored = $this->restoreService->restore($backup, [BackupServiceInterface::TARGET_CUSTOM], ['skip_pre_restore_backup' => true]);

        $this->assertTrue($restored->success, (string) $restored->error);
        $this->assertSame('original', File::get(base_path($this->customDirRelative).'/keep.txt'));
    }

    /**
     * @param  list<string>  $names
     */
    private function zipWith(array $names): ZipArchive
    {
        $path = $this->sandbox.'/'.uniqid('entries-', true).'.zip';
        File::ensureDirectoryExists($this->sandbox);
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE);
        foreach ($names as $name) {
            str_ends_with($name, '/') ? $zip->addEmptyDir(rtrim($name, '/')) : $zip->addFromString($name, 'x');
        }
        $zip->close();
        $zip->open($path);

        return $zip;
    }
}
