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

use App\Helpers\LocaleHelper;
use App\Services\I18n\SourceLanguageChange;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Validator;

/**
 * Refuse an unconfirmed change of a record's source language
 *
 * Pairs with <x-content-editor.source-language>. Changing a saved record's
 * language to one it has no translation in leaves the old language with no
 * text of its own, so the change needs the confirmation toggle the
 * component shows.
 *
 * ```php
 * use ValidatesSourceLanguageChange;
 *
 * public function withValidator(Validator $validator): void
 * {
 *     $this->checkSourceLanguageChange($validator, $post, $post->sourceLocale(), Post::TRANSLATABLE_FIELDS);
 * }
 * ```
 *
 * @mixin \Illuminate\Foundation\Http\FormRequest
 */
trait ValidatesSourceLanguageChange
{
    /**
     * @param  Model|null  $model  The saved record; null on create
     * @param  string  $savedLocale  The record's source language as saved
     * @param  list<string>  $fields  The record's translatable fields
     */
    protected function checkSourceLanguageChange(
        Validator $validator,
        ?Model $model,
        string $savedLocale,
        array $fields,
        string $name = 'lang',
        string $confirmName = 'confirm_lang_change',
    ): void {
        $validator->after(function (Validator $validator) use ($model, $savedLocale, $fields, $name, $confirmName): void {
            $lang = $this->input($name);
            if ($model === null || ! $model->exists || ! is_string($lang) || $lang === '' || $validator->errors()->has($name)) {
                return;
            }

            if ($lang === $savedLocale
                || $this->boolean($confirmName)
                || app(SourceLanguageChange::class)->hasTranslation($model, $fields, $lang)) {
                return;
            }

            $validator->errors()->add($name, __('components/content-editor.source_language_unconfirmed', [
                'old' => LocaleHelper::getLocaleName($savedLocale, false),
            ]));
        });
    }
}
