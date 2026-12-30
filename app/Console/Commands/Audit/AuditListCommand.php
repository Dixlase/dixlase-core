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

namespace App\Console\Commands\Audit;

use App\Console\Commands\Audit\Concerns\FiltersAuditLog;
use App\Models\AuditLog;
use App\Services\Audit\AuditLogFilter;
use Illuminate\Console\Command;

/**
 * Read the audit log (#1422), newest first, with the admin panel's
 * filters.
 */
class AuditListCommand extends Command
{
    use FiltersAuditLog;

    protected $description = 'List audit log entries, newest first';

    public function __construct()
    {
        $this->signature = 'dls:audit:list'.self::filterSignature().'
                            {--limit=50 : The most entries to print}
                            {--json : Print the entries as JSON, with their context}';

        parent::__construct();
    }

    public function handle(): int
    {
        $filters = $this->filters();
        if ($filters === null) {
            return self::FAILURE;
        }

        $query = AuditLogFilter::query($filters);
        $total = (clone $query)->count();
        $logs = $query->limit(max(1, (int) $this->option('limit')))->get();

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'total' => $total,
                'entries' => $logs->map(fn (AuditLog $log): array => AuditLogFilter::jsonRow($log))->values()->all(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        if ($logs->isEmpty()) {
            $this->info(__('admin/command/audit-log.none'));

            return self::SUCCESS;
        }

        $this->table(
            ['ID', __('admin/command/audit-log.col_time'), __('admin/command/audit-log.col_action'), __('admin/command/audit-log.col_severity'), __('admin/command/audit-log.col_actor'), __('admin/command/audit-log.col_target')],
            $logs->map(function (AuditLog $log): array {
                $row = AuditLogFilter::jsonRow($log);

                return [$row['id'], $row['occurred_at'], $row['action'], $row['severity'], $row['actor_name'] ?? '-', $row['target_label'] ?? '-'];
            })->all(),
        );
        if ($total > $logs->count()) {
            $this->line(__('admin/command/audit-log.more', ['shown' => $logs->count(), 'total' => $total]));
        }

        return self::SUCCESS;
    }
}
