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
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep the key certificate the key-publishing service returns next to a
     * key (#1369). Stored as received and verified again on every use, so a
     * changed row cannot raise a key's tier.
     *
     * Added as a new migration because released versions have already run
     * the create migration of `authority_public_keys`. Idempotent.
     */
    public function up(): void
    {
        if (! Schema::hasTable('authority_public_keys') || Schema::hasColumn('authority_public_keys', 'certificate')) {
            return;
        }

        Schema::table('authority_public_keys', function (Blueprint $table) {
            $table->text('certificate')->nullable()->after('public_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('authority_public_keys') && Schema::hasColumn('authority_public_keys', 'certificate')) {
            Schema::table('authority_public_keys', function (Blueprint $table) {
                $table->dropColumn('certificate');
            });
        }
    }
};
