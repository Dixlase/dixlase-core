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

namespace App\Http\Requests\Admin\Settings\Systems;

use Illuminate\Foundation\Http\FormRequest;

class AdminSystemDatabaseCleanupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Core cleanup types
        $coreTypes = array_keys(config('admin.database-cleanup', []));

        // Plugin cleanup types
        $pluginTypes = [];
        $pluginCleanupInfo = app(\App\Services\DatabaseCleanupService::class)->getPluginCleanupInfo();
        if (! empty($pluginCleanupInfo)) {
            $pluginTypes = array_keys($pluginCleanupInfo);
        }

        // Combine all types
        $allTypes = array_merge($coreTypes, $pluginTypes, ['all']);

        return [
            'type' => 'required|in:'.implode(',', $allTypes),
            // The Clean Up All form sends all_days, not days (#1468).
            'days' => 'required_unless:type,all|integer|min:0|max:365',
            'all_days' => 'required_if:type,all|integer|min:0|max:365',
        ];
    }
}
