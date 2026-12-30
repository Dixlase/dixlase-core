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

namespace App\Console\Commands\Maintenance;

use App\Console\Commands\Maintenance\Concerns\WorksWithMaintenance;
use App\Console\Commands\Member\Concerns\WorksWithMembers;
use App\Enums\Permission;
use Illuminate\Console\Command;

/**
 * Turn maintenance mode off (#1416) and clear any schedule, keeping the
 * message for next time.
 */
class MaintenanceOffCommand extends Command
{
    use WorksWithMaintenance;
    use WorksWithMembers;

    protected $signature = 'dls:maintenance:off
                            {--site= : The site, by slug or ID (the current site when left out)}
                            {--as= : The member the change is recorded under (ID, e-mail address or account name)}
                            {--json : Print the new state as JSON}';

    protected $description = 'Turn maintenance mode off';

    public function handle(): int
    {
        if (! $this->selectSite()) {
            return self::FAILURE;
        }

        $actor = $this->resolveActor(Permission::SETTINGS_BASE);
        if ($actor === null) {
            return self::FAILURE;
        }

        if (! $this->attempt(fn () => $this->writeSettings($actor, [
            'maintenance_mode' => 0,
            'maintenance_message' => $this->currentState()['message'],
            'maintenance_auto_release' => 0,
            'maintenance_start_at' => null,
            'maintenance_release_at' => null,
        ]))) {
            return self::FAILURE;
        }

        $this->printState($this->currentState());

        return self::SUCCESS;
    }
}
