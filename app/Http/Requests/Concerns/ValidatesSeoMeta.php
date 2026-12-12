<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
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

namespace App\Http\Requests\Concerns;

/**
 * The `seo_meta` input of a content form request
 *
 * Pairs with App\Services\Seo\ContentSeoMeta. The media picker submits an
 * empty string or "0" for "no image", which the `exists` rule would refuse;
 * normaliseSeoMetaInput() turns those into null first.
 *
 * ```php
 * use ValidatesSeoMeta;
 *
 * protected function prepareForValidation(): void
 * {
 *     $this->normaliseSeoMetaInput();
 * }
 *
 * public function rules(): array
 * {
 *     return [...$this->seoMetaRules()];
 * }
 * ```
 *
 * @mixin \Illuminate\Foundation\Http\FormRequest
 */
trait ValidatesSeoMeta
{
    protected function normaliseSeoMetaInput(): void
    {
        $seoMeta = $this->input('seo_meta');
        if (! is_array($seoMeta)) {
            return;
        }

        if (in_array($seoMeta['ogp_media_id'] ?? null, ['', '0', 0], true)) {
            $seoMeta['ogp_media_id'] = null;
            $this->merge(['seo_meta' => $seoMeta]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    protected function seoMetaRules(): array
    {
        return [
            'seo_meta' => ['sometimes', 'nullable', 'array'],
            'seo_meta.description' => ['nullable', 'string', 'max:300'],
            'seo_meta.ogp_media_id' => ['nullable', 'integer', 'exists:media,id'],
        ];
    }
}
