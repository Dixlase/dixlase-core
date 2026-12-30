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

namespace App\Console\Commands\Backup;

use App\Contracts\Backup\BackupServiceInterface;
use App\Models\BackupRecord;
use Illuminate\Console\Command;

/**
 * Delete backups by ID (#1426), as the admin panel does: the archive is
 * removed, the record is marked deleted and the deletion is in the audit
 * log. dls:backup:cleanup deletes only expired ones.
 */
class BackupDeleteCommand extends Command
{
    protected $signature = 'dls:backup:delete
                            {id* : The backups to delete, by ID (see dls:backup:list)}
                            {--dry-run : Show what would be deleted without deleting it.}
                            {--force : Delete without asking.}
                            {--json : Print the result as JSON.}';

    protected $description = 'Delete backups and their archives';

    public function handle(BackupServiceInterface $backupService): int
    {
        /** @var list<string> $ids */
        $ids = array_values(array_unique(array_map('strval', (array) $this->argument('id'))));

        $records = [];
        $missing = [];
        foreach ($ids as $id) {
            $record = ctype_digit($id) ? BackupRecord::find((int) $id) : null;
            if (! $record instanceof BackupRecord || $record->status === BackupRecord::STATUS_DELETED) {
                $missing[] = $id;

                continue;
            }
            $records[] = $record;
        }

        if ($missing !== []) {
            $this->error('No backup to delete with ID: '.implode(', ', $missing).'. Nothing was deleted.');

            return self::FAILURE;
        }

        if (! $this->option('json')) {
            foreach ($records as $record) {
                $this->line(sprintf('  #%d  %s  %s  %s', $record->id, $record->created_at?->format('Y-m-d H:i:s') ?? '-', $record->type, $record->file_name));
            }
        }

        if ($this->option('dry-run')) {
            if ($this->option('json')) {
                $this->printResult(array_map(fn (BackupRecord $r): int => (int) $r->id, $records), [], true);
            } else {
                $this->warn('Dry run: '.count($records).' backup(s) would be deleted. Nothing was deleted.');
            }

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Delete '.count($records).' backup(s)? The archives cannot be recovered.')) {
            $this->warn('Cancelled. Nothing was deleted.');

            return self::FAILURE;
        }

        $deleted = [];
        $failed = [];
        foreach ($records as $record) {
            if ($backupService->delete($record)) {
                $deleted[] = (int) $record->id;
            } else {
                $failed[] = (int) $record->id;
            }
        }

        if ($this->option('json')) {
            $this->printResult($deleted, $failed, false);
        } else {
            $this->info('Deleted '.count($deleted).' backup(s).');
            if ($failed !== []) {
                $this->error('Could not delete: #'.implode(', #', $failed).' (the archive could not be removed).');
            }
        }

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  list<int>  $deleted
     * @param  list<int>  $failed
     */
    private function printResult(array $deleted, array $failed, bool $dryRun): void
    {
        $this->line((string) json_encode(['dry_run' => $dryRun, 'deleted' => $deleted, 'failed' => $failed], JSON_PRETTY_PRINT));
    }
}
