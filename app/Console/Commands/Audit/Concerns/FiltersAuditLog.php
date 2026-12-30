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

namespace App\Console\Commands\Audit\Concerns;

/**
 * The filter options of dls:audit:list and dls:audit:export (#1422), mapped
 * to the names the admin panel's audit log screen uses.
 */
trait FiltersAuditLog
{
    /** Option name => filter name */
    private const OPTION_FILTERS = [
        'category' => 'category',
        'action' => 'action',
        'severity' => 'severity',
        'outcome' => 'outcome',
        'actor' => 'actor_name',
        'ip' => 'ip_address',
        'plugin' => 'plugin_name',
        'from' => 'date_from',
        'to' => 'date_to',
        'search' => 'search',
    ];

    protected static function filterSignature(): string
    {
        return '
                            {--category= : Only this category (account, security, system, content, ...)}
                            {--action= : Only this action (member.created, ...)}
                            {--severity= : Only this severity (info, warning, error, ...)}
                            {--outcome= : Only this outcome (success, failure, denied, ...)}
                            {--actor= : Only entries whose actor name contains this}
                            {--ip= : Only entries whose IP address contains this}
                            {--plugin= : Only entries recorded by this plugin}
                            {--from= : From this day (YYYY-MM-DD)}
                            {--to= : Up to and including this day (YYYY-MM-DD)}
                            {--search= : Actor, target, action or IP address contains this}';
    }

    /**
     * The filters the options give, or null after printing a bad date.
     *
     * @return array<string, string>|null
     */
    protected function filters(): ?array
    {
        $filters = [];
        foreach (self::OPTION_FILTERS as $option => $filter) {
            $value = trim((string) $this->option($option));
            if ($value === '') {
                continue;
            }
            if (($option === 'from' || $option === 'to') && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                $this->error(__('admin/command/audit-log.invalid_date', ['option' => '--'.$option, 'value' => $value]));

                return null;
            }
            $filters[$filter] = $value;
        }

        return $filters;
    }
}
