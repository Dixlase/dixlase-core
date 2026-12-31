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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Remove media settings that nothing reads (#1508).
     *
     * max_file_size was saved from a hidden field of the settings screen,
     * and storage_disk and generate_thumbnails were seeded, but no code
     * reads any of them: uploads are held to the per-type limits
     * (max_file_size_image and the rest), the disk comes from
     * config('admin.files.storageDisk'), and no thumbnails are made. The
     * seeder no longer writes them; this removes the rows existing sites
     * already have. Idempotent; a no-op on a fresh install.
     */
    public function up(): void
    {
        if (! Schema::hasTable('media_settings')) {
            return;
        }

        DB::table('media_settings')
            ->whereIn('name', ['max_file_size', 'storage_disk', 'generate_thumbnails'])
            ->delete();
    }

    /**
     * Reverse the migrations.
     *
     * Intentionally a no-op: the rows were never read, so leaving them out
     * changes nothing.
     */
    public function down(): void
    {
        //
    }
};
