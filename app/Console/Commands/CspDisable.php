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

use App\Console\Traits\AnnouncesRenamedName;
use App\Models\SecuritySetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class CspDisable extends Command
{
    use AnnouncesRenamedName;

    /** The name before #1404, kept until GA */
    protected $aliases = ['dixlase:csp:disable'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dls:csp:disable';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Disable CSP (for emergency recovery)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        try {
            // Disable CSP
            SecuritySetting::set('csp_enabled', 0);

            // Clear cache
            Cache::flush();

            $this->info(__('console/commands/csp_disable.csp_disabled_success'));
            $this->info(__('console/commands/csp_disable.csp_disabled_log').now());

            // Log to record
            \Log::channel('stack')->warning('Executing CSP disable command', [
                'command' => 'dls:csp:disable',
                'user' => 'CLI',
                'timestamp' => now(),
            ]);

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error(__('console/commands/csp_disable.csp_disable_failed').$e->getMessage());

            return Command::FAILURE;
        }
    }
}
