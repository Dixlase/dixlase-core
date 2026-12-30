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
 * Export the audit log (#1422) as the admin panel does: the same filters,
 * the same CSV columns (UTF-8 with a BOM), at most the same number of rows.
 * JSON carries each entry's context as well.
 */
class AuditExportCommand extends Command
{
    use FiltersAuditLog;

    protected $description = 'Export audit log entries as CSV or JSON';

    public function __construct()
    {
        $this->signature = 'dls:audit:export'.self::filterSignature().'
                            {--format=csv : csv or json}
                            {--output= : Write to this file instead of the standard output}';

        parent::__construct();
    }

    public function handle(): int
    {
        $format = strtolower((string) $this->option('format'));
        if (! in_array($format, ['csv', 'json'], true)) {
            $this->error(__('admin/command/audit-log.invalid_format', ['format' => $format]));

            return self::FAILURE;
        }

        $filters = $this->filters();
        if ($filters === null) {
            return self::FAILURE;
        }

        $output = trim((string) $this->option('output'));
        if ($output !== '' && (is_dir($output) || ! is_dir(dirname($output)))) {
            $this->error(__('admin/command/audit-log.invalid_output', ['path' => $output]));

            return self::FAILURE;
        }

        $logs = AuditLogFilter::query($filters)->limit(AuditLogFilter::EXPORT_LIMIT)->get();

        $handle = fopen($output === '' ? 'php://memory' : $output, $output === '' ? 'w+' : 'w');
        if ($handle === false) {
            $this->error(__('admin/command/audit-log.invalid_output', ['path' => $output]));

            return self::FAILURE;
        }

        if ($format === 'csv') {
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, AuditLogFilter::EXPORT_HEADERS);
            foreach ($logs as $log) {
                fputcsv($handle, AuditLogFilter::exportRow($log));
            }
        } else {
            fwrite($handle, (string) json_encode(
                $logs->map(fn (AuditLog $log): array => AuditLogFilter::jsonRow($log))->values()->all(),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            ).PHP_EOL);
        }

        if ($output === '') {
            rewind($handle);
            $this->output->write((string) stream_get_contents($handle));
        }
        fclose($handle);

        // Notes go to stderr, so a pipe still gets only the export
        $stderr = $this->getOutput()->getErrorStyle();
        if ($output !== '') {
            $stderr->writeln(__('admin/command/audit-log.exported', ['count' => $logs->count(), 'path' => $output]));
        }
        if ($logs->count() >= AuditLogFilter::EXPORT_LIMIT) {
            $stderr->writeln(__('admin/command/audit-log.limit_reached', ['limit' => AuditLogFilter::EXPORT_LIMIT]));
        }

        return self::SUCCESS;
    }
}
