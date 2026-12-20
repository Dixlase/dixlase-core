{{--
This file is part of Dixlase.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

Dixlase is dual-licensed. You may use this file under either:

  (a) the GNU Affero General Public License version 3, as
      published by the Free Software Foundation, together with the
      Dixlase Plugin and Theme Exception (see
      LICENSE-EXCEPTIONS for full exception terms); or

  (b) a commercial license agreement obtained from exc-D inc.
      (see LICENSE-COMMERCIAL, or contact info@dixlase.org).

Unless you have entered into a commercial license agreement, this
file is governed by the AGPL terms below.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published by
the Free Software Foundation, version 3 of the License.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU Affero General Public License for more details.

You should have received a copy of the GNU Affero General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.
--}}

{{-- The radio field type's input. Variables: see FieldTypeInterface::view().
     Nothing is checked until the editor picks a choice. An optional field
     also offers "None", so a choice can be taken back. --}}
@php
    $choices = app(\App\Fields\Types\RadioFieldType::class)->choices($field);
    if (! $field->required) {
        $choices += ['' => __('components/form-field.radio_none')];
    }
    $current = is_scalar($value) ? (string) $value : null;
    $first = true;
@endphp
<div role="radiogroup" class="space-y-2 my-2" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
    @foreach ($choices as $choiceValue => $choiceLabel)
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="radio"
                   @if ($first) id="{{ $id }}" @endif
                   name="{{ $name }}"
                   value="{{ $choiceValue }}"
                   class="h-4 w-4 cursor-pointer"
                   @if ($current !== null && $current === (string) $choiceValue) checked @endif
                   @if ($field->required) required @endif>
            <span class="text-sm text-gray-700 dark:text-gray-200">{{ $choiceLabel }}</span>
        </label>
        @php $first = false; @endphp
    @endforeach
</div>
