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

{{-- The select field type's input. Variables: see FieldTypeInterface::view().
     Every select starts on an empty option, a required one too: the browser
     would otherwise preselect the first choice, and a save without looking
     would store it. `required` refuses the empty option. --}}
@php
    $choices = app(\App\Fields\Types\SelectFieldType::class)->choices($field);
    $choices = ['' => __('components/form-field.select_placeholder')] + $choices;
@endphp
<x-form-select
    :id="$id"
    :name="$name"
    :options="$choices"
    :value="is_scalar($value) ? (string) $value : ''"
    :required="$field->required"
/>
