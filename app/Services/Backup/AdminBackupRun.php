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

use App\DTO\Backup\BackupResultDTO;
use Illuminate\Support\Facades\File;

/**
 * The backup started from the admin panel, while it runs in a detached
 * process, and its result until the backup list has shown it (#1323).
 *
 * One JSON file, changed under a lock, so two clicks cannot start two
 * backups. It lives in the backup work directory, which no backup target
 * collects: a restored archive must not bring back a run that is long over.
 *
 * A process can die without reporting (memory limit, reboot). A run whose
 * process is gone therefore counts as failed instead of blocking the next.
 *
 * @internal
 */
class AdminBackupRun
{
    /** Seconds the detached process has to report that it started */
    private const START_TIMEOUT = 60;

    /** A process id can be reused, so no run is believed for longer than this */
    private const MAX_RUNTIME = 86400;

    /**
     * Claim the run. False when another one is still going.
     *
     * @param  string[]  $targets
     */
    public function tryStart(array $targets): bool
    {
        return $this->locked(function (array $state) use ($targets): array {
            if ($this->isActive($state)) {
                return [$state, false];
            }

            return [['status' => 'starting', 'started_at' => time(), 'targets' => array_values($targets)], true];
        });
    }

    /**
     * Called by the detached process once it runs.
     */
    public function markRunning(int $pid): void
    {
        $this->locked(fn (array $state): array => [
            ['status' => 'running', 'pid' => $pid] + $state + ['started_at' => time(), 'targets' => []],
            null,
        ]);
    }

    public function finish(BackupResultDTO $result): void
    {
        $this->locked(fn (array $state): array => [[
            'status' => 'finished',
            'success' => $result->success,
            'file_size' => $result->fileSize,
            'duration' => $result->duration,
            'error' => $result->error,
        ], null]);
    }

    /**
     * The run in progress, or null.
     *
     * @return array{started_at: int, targets: string[]}|null
     */
    public function running(): ?array
    {
        $state = $this->locked(fn (array $state): array => [$state, $state]);

        return $this->isActive($state)
            ? ['started_at' => (int) $state['started_at'], 'targets' => (array) ($state['targets'] ?? [])]
            : null;
    }

    /**
     * The result nobody has seen yet, or null; asking for it clears it. A
     * run whose process went away without a result is a failure with no error.
     *
     * @return array{success: bool, file_size: int, duration: float, error: ?string}|null
     */
    public function pullResult(): ?array
    {
        return $this->locked(function (array $state): array {
            if ($state === [] || $this->isActive($state)) {
                return [$state, null];
            }

            return [[], [
                'success' => (bool) ($state['success'] ?? false),
                'file_size' => (int) ($state['file_size'] ?? 0),
                'duration' => (float) ($state['duration'] ?? 0),
                'error' => isset($state['error']) ? (string) $state['error'] : null,
            ]];
        });
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function isActive(array $state): bool
    {
        $age = time() - (int) ($state['started_at'] ?? 0);

        return match ($state['status'] ?? null) {
            'starting' => $age <= self::START_TIMEOUT,
            'running' => $age <= self::MAX_RUNTIME && $this->processExists((int) ($state['pid'] ?? 0)),
            default => false,
        };
    }

    /**
     * Whether the process is there. Where that cannot be told, it is
     * believed to be, until MAX_RUNTIME.
     */
    protected function processExists(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }

        if (function_exists('posix_kill')) {
            // EPERM: it exists, but belongs to another user.
            return posix_kill($pid, 0) || posix_get_last_error() === 1;
        }

        return is_dir('/proc/self') ? is_dir('/proc/'.$pid) : true;
    }

    protected function statePath(): string
    {
        return storage_path('app/private/.backup-tmp/admin-run.json');
    }

    /**
     * Read and rewrite the state under an exclusive lock.
     *
     * @template T
     *
     * @param  callable(array<string, mixed>): array{0: array<string, mixed>, 1: T}  $change  Returns the new state and the value to hand back
     * @return T
     */
    private function locked(callable $change): mixed
    {
        $path = $this->statePath();
        File::ensureDirectoryExists(dirname($path));

        $handle = fopen($path, 'c+');
        if ($handle === false) {
            throw new \RuntimeException("Cannot open the backup run state: {$path}");
        }

        try {
            flock($handle, LOCK_EX);
            $decoded = json_decode((string) stream_get_contents($handle), true);
            $state = is_array($decoded) ? $decoded : [];

            [$new, $value] = $change($state);

            if ($new !== $state) {
                ftruncate($handle, 0);
                rewind($handle);
                fwrite($handle, (string) json_encode($new, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                fflush($handle);
            }

            return $value;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
