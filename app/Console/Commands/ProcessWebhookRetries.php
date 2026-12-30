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

namespace App\Console\Commands;

use App\Console\Traits\AnnouncesRenamedName;
use App\Services\WebhookDispatcher;
use Illuminate\Console\Command;

/**
 * Process pending webhook retries
 *
 * This command should be scheduled to run periodically (e.g., every minute)
 * to process webhooks that need to be retried.
 */
class ProcessWebhookRetries extends Command
{
    use AnnouncesRenamedName;

    /** The name before #1404, kept until GA */
    protected $aliases = ['webhooks:retry'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dls:webhooks:retry';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process pending webhook retries';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = WebhookDispatcher::processRetries();

        if ($count > 0) {
            $this->info("Queued {$count} webhook(s) for retry.");
        } else {
            $this->info('No webhooks pending retry.');
        }

        return self::SUCCESS;
    }
}
