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

namespace App\Console\Commands;

use App\Console\Traits\PrintsJson;
use App\Models\ExtensionSource;
use Illuminate\Console\Command;

class SourceList extends Command
{
    use PrintsJson;

    protected $signature = 'dls:source:list
                            {--json : Print the sources as JSON}';

    protected $description = 'List all registered extension sources';

    public function handle(): int
    {
        $sources = ExtensionSource::query()->orderBy('priority')->get();

        if ($this->wantsJson()) {
            $this->printJson($sources->map(fn (ExtensionSource $source): array => [
                'id' => $source->id,
                'name' => $source->name,
                'type' => $source->type,
                'owner' => $source->owner,
                'enabled' => (bool) $source->is_enabled,
                'official' => (bool) $source->is_official,
                'priority' => $source->priority,
                'last_checked_at' => $source->last_checked_at?->toIso8601String(),
            ])->all());

            return self::SUCCESS;
        }

        if ($sources->isEmpty()) {
            $this->info('No extension sources registered.');

            return self::SUCCESS;
        }

        $rows = $sources->map(fn (ExtensionSource $source) => [
            $source->id,
            $source->name,
            $source->type,
            $source->owner ?? '-',
            $source->is_enabled ? 'Yes' : 'No',
            $source->is_official ? 'Official' : 'Third-party',
            $source->priority,
            $source->last_checked_at?->diffForHumans() ?? 'Never',
        ]);

        $this->table(
            ['ID', 'Name', 'Type', 'Owner', 'Enabled', 'Status', 'Priority', 'Last Check'],
            $rows
        );

        return self::SUCCESS;
    }
}
