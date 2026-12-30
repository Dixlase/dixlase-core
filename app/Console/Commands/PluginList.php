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
use App\Models\Plugin;
use Illuminate\Console\Command;

class PluginList extends Command
{
    use PrintsJson;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dls:plugin:list
                            {--json : Print the plugins as JSON}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List installed plugins';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $plugins = Plugin::query()->orderBy('name')->get()->map(fn (Plugin $plugin): array => [
            'id' => $plugin->id,
            'name' => $plugin->name,
            'slug' => $plugin->slug,
            'directory' => $plugin->directory,
            'version' => $plugin->version,
            'enabled' => $plugin->isEnabled(),
        ])->all();

        if ($this->wantsJson()) {
            $this->printJson($plugins);

            return self::SUCCESS;
        }

        if ($plugins === []) {
            $this->info('No plugins installed.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'Slug', 'Version', 'Status'],
            array_map(fn (array $p): array => [$p['id'], $p['name'], $p['slug'], $p['version'], $p['enabled'] ? 'Enabled' : 'Disabled'], $plugins),
        );

        return self::SUCCESS;
    }
}
