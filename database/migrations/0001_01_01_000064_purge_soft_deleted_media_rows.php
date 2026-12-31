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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove the media rows that earlier versions left soft-deleted (#1509).
     *
     * Deleting a file used to remove it from storage but only soft-delete its
     * row, and nothing ever restored or purged those rows. Deleting a file now
     * removes the row outright, so the rows left behind are cleared once here,
     * together with their tag links. Storage is not touched: the files were
     * removed when the rows were soft-deleted, and a later upload may have
     * reused the same path.
     */
    public function up(): void
    {
        if (! Schema::hasTable('media') || ! Schema::hasColumn('media', 'deleted_at')) {
            return;
        }

        $trashed = DB::table('media')->whereNotNull('deleted_at')->select('id');

        if (Schema::hasTable('media_media_tag')) {
            DB::table('media_media_tag')->whereIn('media_id', $trashed)->delete();
        }

        DB::table('media')->whereNotNull('deleted_at')->delete();
    }

    /**
     * Reverse the migrations.
     *
     * The purged rows pointed at files that no longer exist, so there is
     * nothing to bring back.
     */
    public function down(): void
    {
        //
    }
};
