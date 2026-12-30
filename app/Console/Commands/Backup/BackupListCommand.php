<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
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

namespace App\Console\Commands\Backup;

use App\Console\Traits\PrintsJson;
use App\Models\BackupRecord;
use App\Services\Backup\BackupArchiveSigner;
use Illuminate\Console\Command;

/**
 * Backup list display command
 *
 * Example:
 *   php artisan dls:backup:list
 *   php artisan dls:backup:list --limit=50
 *   php artisan dls:backup:list --all
 */
class BackupListCommand extends Command
{
    use PrintsJson;

    protected $signature = 'dls:backup:list
                            {--all : Include deleted records.}
                            {--limit=20 : Maximum number of records to show.}
                            {--json : Print the backups as JSON.}';

    protected $description = 'List backup records';

    public function handle(BackupArchiveSigner $signer): int
    {
        $query = BackupRecord::query()->orderByDesc('created_at');

        if (! $this->option('all')) {
            $query->whereNotIn('status', [BackupRecord::STATUS_DELETED]);
        }

        $records = $query->limit((int) $this->option('limit'))->get();

        if ($this->wantsJson()) {
            $this->printJson($records->map(fn (BackupRecord $r): array => [
                'id' => $r->id,
                'created_at' => $r->created_at?->toIso8601String(),
                'type' => $r->type,
                'targets' => array_values($r->targets ?? []),
                'file_size' => (int) $r->file_size,
                'status' => $r->status,
                'signature' => $signer->check($r),
            ])->all());

            return self::SUCCESS;
        }

        if ($records->isEmpty()) {
            $this->info('No backups found.');

            return self::SUCCESS;
        }

        $rows = $records->map(fn (BackupRecord $r) => [
            'id' => $r->id,
            'created' => $r->created_at?->format('Y-m-d H:i:s') ?? '-',
            'type' => $r->type,
            'targets' => implode(',', $r->targets ?? []),
            'size' => $this->formatBytes((int) $r->file_size),
            'status' => $r->status,
            'signature' => $signer->check($r),
        ])->toArray();

        $this->table(
            ['ID', 'Created', 'Type', 'Targets', 'Size', 'Status', 'Signature'],
            $rows,
        );

        return self::SUCCESS;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes === 0) {
            return '-';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);

        return round($bytes / pow(1024, $i), $i > 0 ? 2 : 0).' '.$units[$i];
    }
}
