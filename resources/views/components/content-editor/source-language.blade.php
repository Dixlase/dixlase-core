{{--
This file is part of Dixlase.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

@api Available for plugins/themes as <x-content-editor.source-language />

Dixlase is dual-licensed. You may use this file under either:

  (a) the GNU Affero General Public License version 3 or later, as
      published by the Free Software Foundation, together with the
      Dixlase Plugin and Theme Exception (see
      LICENSE-EXCEPTIONS for full exception terms); or

  (b) a commercial license agreement obtained from exc-D inc.
      (see LICENSE-COMMERCIAL, or contact info@dixlase.org).

Unless you have entered into a commercial license agreement, this
file is governed by the AGPL terms below.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU Affero General Public License for more details.

You should have received a copy of the GNU Affero General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.

{{--
The "language this is written in" select of a content editor, shown while
the site serves more than one locale (locale URL routing on); otherwise it
renders nothing.

On a saved record, changing it to a language the record has no translation
in would leave the old language with no text of its own, so a confirmation
toggle appears; refuse the change unconfirmed with
App\Http\Requests\Concerns\ValidatesSourceLanguageChange, and move the
translations on save with App\Services\I18n\SourceLanguageChange::move().
Which languages have a translation is asked of core's TranslationResolver.

model         The record; null or unsaved on create
fields        The record's translatable fields
sourceLocale  The record's source language as saved (edit only)
value         The selected language (old() input included)
options       [locale => name]; the supported locales by default
name / confirmName  Field names, "lang" / "confirm_lang_change"
label / help / changeHelp  Override the label and the create / edit help
--}}

@props([
    'model' => null,
    'fields' => [],
    'sourceLocale' => null,
    'value' => null,
    'options' => null,
    'name' => 'lang',
    'confirmName' => 'confirm_lang_change',
    'label' => null,
    'help' => null,
    'changeHelp' => null,
])

@if (\App\Helpers\LocaleHelper::localeUrlRoutingEnabled())
    @php
        $isEdit = $model instanceof \Illuminate\Database\Eloquent\Model && $model->exists && filled($sourceLocale);
        $choices = $options ?? \App\Helpers\LocaleHelper::supportedLocaleOptions();
        $selected = (string) old($name, $value ?? $sourceLocale ?? array_key_first($choices));
        $translated = $isEdit
            ? app(\App\Services\I18n\SourceLanguageChange::class)->translatedLocales($model, array_values((array) $fields), array_map('strval', array_keys($choices)))
            : [];
        $needsConfirmation = $isEdit && $selected !== $sourceLocale && ! in_array($selected, $translated, true);
    @endphp

    <div {{ $attributes }}
         @if ($isEdit)
             x-data="contentSourceLanguage"
             data-name="{{ $name }}"
             data-current="{{ $sourceLocale }}"
             data-translated="{{ implode(',', $translated) }}"
             @change="pick($event)"
         @endif
    >
        <x-form-label :for="$name" :text="$label ?? __('components/content-editor.source_language_label')" />
        <x-form-select :id="$name" :name="$name" :options="$choices" :value="$selected" />
        <x-form-help-text :text="$isEdit
            ? ($changeHelp ?? __('components/content-editor.source_language_change_help'))
            : ($help ?? __('components/content-editor.source_language_help'))" />
        <x-form-error :name="$name" />

        @if ($isEdit)
            <div class="mt-2" x-show="needsConfirmation" @unless ($needsConfirmation) x-cloak @endunless>
                <x-form-toggle
                    :id="$confirmName"
                    :name="$confirmName"
                    :label="__('components/content-editor.source_language_confirm', ['old' => \App\Helpers\LocaleHelper::getLocaleName($sourceLocale, false)])"
                    :checked="(bool) old($confirmName, false)"
                />
            </div>
        @endif
    </div>
@endif
