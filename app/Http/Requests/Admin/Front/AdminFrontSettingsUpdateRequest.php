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

namespace App\Http\Requests\Admin\Front;

use App\Contracts\Repositories\FrontSettingRepositoryInterface;
use App\Enums\ContentPublishMode;
use App\Models\FrontPage;
use App\Services\Content\FileContentPublisher;
use App\Services\Front\FrontPageDisplayResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminFrontSettingsUpdateRequest extends FormRequest
{
    /**
     * Determine if the request is authorized
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedDisplay = array_merge(
            [FrontPageDisplayResolver::MODE_THEME, FrontPageDisplayResolver::MODE_FORBIDDEN],
            array_keys(app(FrontPageDisplayResolver::class)->availableProviders()),
        );

        $publishModes = array_map(
            static fn (ContentPublishMode $mode): string => $mode->value,
            ContentPublishMode::cases(),
        );
        if (! self::fileSaveModeSelectable()) {
            $publishModes = array_values(array_diff($publishModes, [ContentPublishMode::FILE_SAVE->value]));
        }

        return [
            'publish_mode' => ['required', Rule::in($publishModes)],
            'front_page_display' => ['required', 'string', Rule::in($allowedDisplay)],
        ];
    }

    /**
     * Validation messages
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        // Say why "Show on file save" was refused; any other unknown value
        // keeps the ordinary message.
        if ($this->input('publish_mode') !== ContentPublishMode::FILE_SAVE->value) {
            return [];
        }

        return [
            'publish_mode.in' => __('admin/front.settings.file_save_unavailable'),
        ];
    }

    /**
     * Whether "Show on file save" may be chosen here
     *
     * It takes effect only in a local environment, so anywhere else it is
     * not offered: choosing it would change nothing. A site that already
     * holds it (a copy of a local site) keeps it, so saving the other
     * settings does not quietly replace it, and a local copy picks it up
     * again (see FileContentPublisher::effectivePublishMode()).
     */
    public static function fileSaveModeSelectable(): bool
    {
        if (FileContentPublisher::fileSaveModeAvailable()) {
            return true;
        }

        $stored = app(FrontSettingRepositoryInterface::class)->get(FrontPage::PUBLISH_MODE_SETTING);

        return ContentPublishMode::fromSetting($stored) === ContentPublishMode::FILE_SAVE;
    }
}
