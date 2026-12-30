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

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * The audit log filters and export rows, shared by the admin panel's audit
 * log screen and CSV export and by the dls:audit:list / export commands
 * (#1422), so all of them select and print the same entries.
 */
final class AuditLogFilter
{
    /** The most rows one export returns */
    public const EXPORT_LIMIT = 10000;

    /** The filter names, as the admin panel's query string uses them */
    public const FILTERS = ['category', 'action', 'severity', 'outcome', 'actor_name', 'ip_address', 'plugin_name', 'date_from', 'date_to', 'search'];

    /** @var list<string> */
    public const EXPORT_HEADERS = [
        'ID', 'Category', 'Action', 'Severity', 'Outcome',
        'Actor Type', 'Actor ID', 'Actor Name',
        'Target Type', 'Target ID', 'Target Label',
        'IP Address', 'User Agent', 'Plugin', 'Request ID',
        'Message', 'Occurred At',
    ];

    /**
     * The entries the filters select, newest first. Empty values are
     * ignored; dates are whole days (Y-m-d).
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<AuditLog>
     */
    public static function query(array $filters): Builder
    {
        $value = static fn (string $key): ?string => isset($filters[$key]) && (string) $filters[$key] !== '' ? (string) $filters[$key] : null;

        $query = AuditLog::query()->orderByDesc('occurred_at');

        foreach (['category', 'action', 'severity', 'outcome', 'plugin_name'] as $exact) {
            if ($value($exact) !== null) {
                $query->where($exact, $value($exact));
            }
        }
        foreach (['actor_name', 'ip_address'] as $partial) {
            if ($value($partial) !== null) {
                $query->where($partial, 'like', '%'.$value($partial).'%');
            }
        }
        if ($value('date_from') !== null) {
            $query->where('occurred_at', '>=', $value('date_from').' 00:00:00');
        }
        if ($value('date_to') !== null) {
            $query->where('occurred_at', '<=', $value('date_to').' 23:59:59');
        }
        if ($value('search') !== null) {
            $search = (string) $value('search');
            $query->where(function ($q) use ($search): void {
                $q->where('actor_name', 'like', '%'.$search.'%')
                    ->orWhere('target_label', 'like', '%'.$search.'%')
                    ->orWhere('action', 'like', '%'.$search.'%')
                    ->orWhere('ip_address', 'like', '%'.$search.'%');
            });
        }

        return $query;
    }

    /**
     * One entry as an export row, in the order of EXPORT_HEADERS.
     *
     * @return list<mixed>
     */
    public static function exportRow(AuditLog $log): array
    {
        $occurred = $log->getAttribute('occurred_at');

        return [
            $log->getKey(),
            $log->getAttribute('category'),
            $log->getAttribute('action'),
            $log->getAttribute('severity'),
            $log->getAttribute('outcome'),
            $log->getAttribute('actor_type'),
            $log->getAttribute('actor_id'),
            $log->getAttribute('actor_name'),
            $log->getAttribute('target_type'),
            $log->getAttribute('target_id'),
            $log->getAttribute('target_label'),
            $log->getAttribute('ip_address'),
            $log->getAttribute('user_agent'),
            $log->getAttribute('plugin_name'),
            $log->getAttribute('request_id'),
            $log->getAttribute('message'),
            $occurred instanceof \DateTimeInterface ? $occurred->format('Y-m-d H:i:s') : null,
        ];
    }

    /**
     * One entry as the commands print it in JSON: the export columns plus
     * the context, with an ISO 8601 time.
     *
     * @return array<string, mixed>
     */
    public static function jsonRow(AuditLog $log): array
    {
        $occurred = $log->getAttribute('occurred_at');

        return [
            'id' => $log->getKey(),
            'category' => $log->getAttribute('category'),
            'action' => $log->getAttribute('action'),
            'severity' => $log->getAttribute('severity'),
            'outcome' => $log->getAttribute('outcome'),
            'actor_type' => $log->getAttribute('actor_type'),
            'actor_id' => $log->getAttribute('actor_id'),
            'actor_name' => $log->getAttribute('actor_name'),
            'target_type' => $log->getAttribute('target_type'),
            'target_id' => $log->getAttribute('target_id'),
            'target_label' => $log->getAttribute('target_label'),
            'ip_address' => $log->getAttribute('ip_address'),
            'user_agent' => $log->getAttribute('user_agent'),
            'plugin' => $log->getAttribute('plugin_name'),
            'request_id' => $log->getAttribute('request_id'),
            'message' => $log->getAttribute('message'),
            'context' => $log->getAttribute('context'),
            'occurred_at' => $occurred instanceof \DateTimeInterface ? $occurred->format(\DateTimeInterface::ATOM) : null,
        ];
    }
}
