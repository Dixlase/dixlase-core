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

namespace App\Console\Commands\Backup;

use App\Models\BackupRecord;
use Illuminate\Console\Command;

/**
 * Set or clear the free-form note on a backup (#1426), as the backup's
 * page in the admin panel does.
 */
class BackupNoteCommand extends Command
{
    protected $signature = 'dls:backup:note
                            {id : The backup, by ID (see dls:backup:list)}
                            {note? : The note (at most 2000 characters); the current one is printed when left out}
                            {--clear : Remove the note.}';

    protected $description = 'Set, show or clear the note on a backup';

    public function handle(): int
    {
        $id = (string) $this->argument('id');
        $record = ctype_digit($id) ? BackupRecord::find((int) $id) : null;
        if (! $record instanceof BackupRecord) {
            $this->error("No backup with ID {$id}.");

            return self::FAILURE;
        }

        $note = $this->argument('note');
        if ($this->option('clear')) {
            $record->update(['note' => null]);
            $this->info("Cleared the note on backup #{$record->id}.");

            return self::SUCCESS;
        }

        if ($note === null) {
            $this->line((string) ($record->note ?? ''));

            return self::SUCCESS;
        }

        if (mb_strlen((string) $note) > 2000) {
            $this->error('The note may be at most 2000 characters.');

            return self::FAILURE;
        }

        $record->update(['note' => (string) $note]);
        $this->info("Saved the note on backup #{$record->id}.");

        return self::SUCCESS;
    }
}
