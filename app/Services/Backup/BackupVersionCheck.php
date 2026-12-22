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

declare(strict_types=1);

namespace App\Services\Backup;

use App\Contracts\Backup\BackupServiceInterface;
use App\Models\BackupRecord;
use App\Models\CoreVersionHistory;
use App\Services\Core\CoreUpdater;

/**
 * Tells whether a restore would leave the database and the core source on
 * different core versions (#1322).
 *
 * A restore runs no migration. Putting back only the database, or only the
 * core source, of another version therefore leaves a schema the code was not
 * written for. The restore stays allowed, because it can be the only way
 * back; this is what the confirmation tells the operator.
 *
 * @internal
 */
final class BackupVersionCheck
{
    /** Key of the version in BackupRecord::$metadata */
    public const METADATA_KEY = 'core_version';

    /** @var list<array{version: string, applied_at: int}>|null Newest first */
    private ?array $history = null;

    /**
     * The core version a backup was taken on, or null when unknown.
     *
     * Backups older than this check do not carry it; for those it is the
     * version the site had been moved to last when the backup was taken.
     */
    public function versionOf(BackupRecord $backup): ?string
    {
        $recorded = $backup->getMetadataValue(self::METADATA_KEY);
        if (is_string($recorded) && $recorded !== '') {
            return $recorded;
        }

        $takenAt = $backup->created_at?->getTimestamp();
        if ($takenAt === null) {
            return null;
        }

        foreach ($this->history() as $entry) {
            if ($entry['applied_at'] <= $takenAt) {
                return $entry['version'];
            }
        }

        return null;
    }

    /**
     * Both versions when the restore would bring back only one of the
     * database and the core source from another version; otherwise null.
     *
     * @param  string[]  $targets  Subset to restore; empty means every target
     * @return array{backup: string, site: string}|null
     */
    public function mismatch(BackupRecord $backup, array $targets = []): ?array
    {
        $available = is_array($backup->targets) ? $backup->targets : [];
        $effective = $targets === [] ? $available : array_intersect($targets, $available);

        $database = in_array(BackupServiceInterface::TARGET_DATABASE, $effective, true);
        $source = in_array(BackupServiceInterface::TARGET_CORE_SOURCE, $effective, true);
        if ($database === $source) {
            return null;
        }

        $site = CoreUpdater::readVersionFromDisk();
        $taken = $this->versionOf($backup);
        if ($site === null || $taken === null || version_compare($taken, $site, '==')) {
            return null;
        }

        return ['backup' => $taken, 'site' => $site];
    }

    /**
     * @return list<array{version: string, applied_at: int}>
     */
    private function history(): array
    {
        if ($this->history !== null) {
            return $this->history;
        }

        $this->history = [];
        foreach (CoreVersionHistory::query()->orderByDesc('id')->get(['id', 'new_version', 'applied_at']) as $row) {
            if ($row->applied_at !== null && (string) $row->new_version !== '') {
                $this->history[] = [
                    'version' => (string) $row->new_version,
                    'applied_at' => $row->applied_at->getTimestamp(),
                ];
            }
        }

        return $this->history;
    }
}
