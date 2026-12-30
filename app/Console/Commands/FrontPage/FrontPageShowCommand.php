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

namespace App\Console\Commands\FrontPage;

use App\Console\Commands\FrontPage\Concerns\WorksWithFrontPage;
use Illuminate\Console\Command;

/**
 * Show the front page (#1430).
 */
class FrontPageShowCommand extends Command
{
    use WorksWithFrontPage;

    protected $signature = 'dls:front:show
                            {--content : Print the body instead of the summary}
                            {--json : Print the summary as JSON}';

    protected $description = 'Show the front page';

    public function handle(): int
    {
        $page = $this->frontPage();
        if ($page === null) {
            $this->error(__('admin/command/front-page.none'));

            return self::FAILURE;
        }

        if ($this->option('content')) {
            $this->line((string) $page->content);

            return self::SUCCESS;
        }

        $summary = $this->describe($page);
        if ($this->option('json')) {
            $this->line((string) json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->table(['Field', 'Value'], array_map(
            fn (string $key, mixed $value): array => [$key, (string) ($value ?? '-')],
            array_keys($summary),
            $summary,
        ));

        return self::SUCCESS;
    }
}
