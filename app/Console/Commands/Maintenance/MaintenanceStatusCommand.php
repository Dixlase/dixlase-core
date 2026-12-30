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
use Illuminate\Console\Command;

/**
 * Show whether maintenance mode is on (#1416), with its message and
 * schedule.
 */
class MaintenanceStatusCommand extends Command
{
    use WorksWithMaintenance;

    protected $signature = 'dls:maintenance:status
                            {--site= : The site, by slug or ID (the current site when left out)}
                            {--json : Print the state as JSON}';

    protected $description = 'Show whether maintenance mode is on';

    public function handle(): int
    {
        if (! $this->selectSite()) {
            return self::FAILURE;
        }

        $this->printState($this->currentState());

        return self::SUCCESS;
    }
}
