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
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

/**
 * Shows the address of the admin login screen
 *
 * The address is chosen at installation and can be changed in the settings, so
 * someone who has lost it has no screen left to look it up on.
 */
class AdminUrlCommand extends Command
{
    use AnnouncesRenamedName;

    /** The name before #1404, kept until GA */
    protected $aliases = ['security:admin-url'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dls:security:admin-url';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show the address of the admin login screen';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // The registered route, not the setting: it is what the site answers
        // to, also when the routes are cached.
        if (! Route::has('admin.login')) {
            $this->error(__('admin/command/admin-url.not_available'));

            return self::FAILURE;
        }

        $this->line(route('admin.login'));

        return self::SUCCESS;
    }
}
