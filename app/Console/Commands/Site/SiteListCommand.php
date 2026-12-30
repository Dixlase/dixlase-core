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

namespace App\Console\Commands\Site;

use App\Console\Traits\PrintsJson;
use App\Models\Site;
use Illuminate\Console\Command;

/**
 * Site list command.
 *
 * Examples:
 *   php artisan dls:site:list
 *   php artisan dls:site:list --include-trashed
 *   php artisan dls:site:list --inactive
 */
class SiteListCommand extends Command
{
    use PrintsJson;

    protected $signature = 'dls:site:list
                            {--include-trashed : Include soft-deleted sites}
                            {--inactive : Include inactive sites}
                            {--json : Print the sites as JSON}';

    protected $description = 'List all sites in the multisite installation';

    public function handle(): int
    {
        $query = Site::query()->orderBy('id');

        if ($this->option('include-trashed')) {
            $query->withTrashed();
        }

        if (! $this->option('inactive')) {
            $query->where('is_active', true);
        }

        $sites = [];
        foreach ($query->get() as $site) {
            $sites[] = [
                'id' => $site->getKey(),
                'slug' => $site->getAttribute('slug'),
                'name' => $site->getAttribute('name'),
                'host' => $site->getAttribute('host'),
                'path_prefix' => $site->getAttribute('path_prefix'),
                'locale' => $site->getAttribute('primary_locale'),
                'timezone' => $site->getAttribute('timezone'),
                'primary' => (bool) $site->getAttribute('is_primary'),
                'active' => (bool) $site->getAttribute('is_active'),
                'trashed' => $site->trashed(),
            ];
        }

        if ($this->wantsJson()) {
            $this->printJson($sites);

            return self::SUCCESS;
        }

        if ($sites === []) {
            $this->warn('No sites found. Run database seeders to create the primary site.');

            return self::SUCCESS;
        }

        $rows = array_map(fn (array $site): array => [
            'id' => $site['id'],
            'slug' => $site['slug'],
            'name' => $site['name'],
            'host' => $site['host'] ?? '-',
            'path_prefix' => $site['path_prefix'] ?? '-',
            'locale' => $site['locale'],
            'timezone' => $site['timezone'],
            'primary' => $site['primary'] ? 'Y' : '',
            'active' => $site['active'] ? 'Y' : '',
            'trashed' => $site['trashed'] ? 'Y' : '',
        ], $sites);

        $this->table(
            ['ID', 'Slug', 'Name', 'Host', 'Path', 'Locale', 'TZ', 'Primary', 'Active', 'Trashed'],
            $rows,
        );

        return self::SUCCESS;
    }
}
