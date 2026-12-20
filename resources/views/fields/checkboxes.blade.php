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

{{-- The checkboxes field type's input. Variables: see FieldTypeInterface::view().
     Sent as <name>[]; nothing checked sends nothing, which is stored as null. --}}
@php
    $choices = app(\App\Fields\Types\CheckboxesFieldType::class)->choices($field);
    $checked = array_map('strval', array_filter(is_array($value) ? $value : [], 'is_scalar'));
    $first = true;
@endphp
<div class="space-y-2 my-2" role="group" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
    @foreach ($choices as $choiceValue => $choiceLabel)
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox"
                   @if ($first) id="{{ $id }}" @endif
                   name="{{ $name }}[]"
                   value="{{ $choiceValue }}"
                   class="checkbox-common"
                   @if (in_array((string) $choiceValue, $checked, true)) checked @endif>
            <span class="text-sm text-gray-700 dark:text-gray-200">{{ $choiceLabel }}</span>
        </label>
        @php $first = false; @endphp
    @endforeach
</div>
