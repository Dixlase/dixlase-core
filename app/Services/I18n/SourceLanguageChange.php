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

namespace App\Services\I18n;

use App\Contracts\TranslationResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

/**
 * Changing the language a saved record is written in
 *
 * The record's own text stays where it is; only the language labels move.
 * The usual reason to change it is a record saved under the wrong
 * language, whose text is already in the language being chosen. A
 * translation filed under that language then belongs to the old one, so
 * move() puts it there. Choosing a language with no translation leaves
 * the old language with no text of its own, which is why the editor asks
 * for a confirmation (<x-content-editor.source-language>,
 * App\Http\Requests\Concerns\ValidatesSourceLanguageChange).
 *
 * Translations are reached through the TranslationResolver contract, so
 * nothing here depends on which extension stores them. Without a bound
 * resolver no record has a translation and nothing moves.
 */
final class SourceLanguageChange
{
    /**
     * Whether the record has a translation of any of the fields in the
     * locale, published or not
     *
     * @param  list<string>  $fields  The record's translatable fields
     */
    public function hasTranslation(Model $model, array $fields, string $locale): bool
    {
        $resolver = $this->resolver();
        if ($resolver === null || ! $model->exists) {
            return false;
        }

        foreach ($fields as $field) {
            if ($resolver->exists($model, $field, $locale)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The locales, out of the given ones, the record has a translation in
     *
     * @param  list<string>  $fields
     * @param  list<string>  $locales
     * @return list<string>
     */
    public function translatedLocales(Model $model, array $fields, array $locales): array
    {
        return array_values(array_filter(
            $locales,
            fn (string $locale): bool => $this->hasTranslation($model, $fields, $locale),
        ));
    }

    /**
     * Move the translation filed under the new source language to the old one
     *
     * Call it when the record is saved with a new source language. Without
     * a translation in the new language nothing moves.
     *
     * @param  list<string>  $fields
     */
    public function move(Model $model, array $fields, string $from, string $to): void
    {
        $resolver = $this->resolver();
        if ($resolver === null || $from === $to) {
            return;
        }

        foreach ($fields as $field) {
            if (! $resolver->exists($model, $field, $to)) {
                continue;
            }

            // all() includes a translation that is not published yet,
            // which resolve() hides.
            $value = $resolver->all($model, $field)[$to] ?? null;
            $resolver->store($model, $field, $value, $from);
            $resolver->delete($model, $field, $to);
        }
    }

    private function resolver(): ?TranslationResolver
    {
        return App::bound(TranslationResolver::class) ? App::make(TranslationResolver::class) : null;
    }
}
