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

namespace App\Console\Commands\Media;

use App\Console\Commands\Media\Concerns\DescribesMedia;
use App\Console\Commands\Media\Concerns\WorksWithMedia;
use Illuminate\Console\Command;

/**
 * Show one file of the media library (#1402).
 */
class MediaShowCommand extends Command
{
    use DescribesMedia;
    use WorksWithMedia;

    protected $signature = 'dls:media:show
                            {media : The file, by ID or by public path (/storage/media/<file>)}
                            {--json : Print the file as JSON}';

    protected $description = 'Show the details of a file in the media library';

    public function handle(): int
    {
        $found = $this->resolveMedia([(string) $this->argument('media')]);
        if ($found === null) {
            return self::FAILURE;
        }

        $details = $this->describe($found->first());

        if ($this->option('json')) {
            $this->printJson($details);

            return self::SUCCESS;
        }

        $rows = [];
        foreach ($details as $field => $value) {
            $rows[] = [$field, is_array($value) ? implode(', ', $value) : (string) $value];
        }
        $this->table([__('admin/media/media_command.column_field'), __('admin/media/media_command.column_value')], $rows);

        return self::SUCCESS;
    }
}
