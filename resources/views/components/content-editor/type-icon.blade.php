{{--
This file is part of Dixlase.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

@api Available for plugins/themes as <x-content-editor.type-icon />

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

{{--
The editor a record is written in, as a small icon for list screens.

The icon and its label come from ContentEditorType, so a type added there
appears in every list that uses this component. The icon has no colour of
its own: it takes the colour of the text it sits in, so it reads as a
label rather than a status (#1365). The label is the tooltip and the
screen-reader text; with showLabel it is printed next to the icon as well. The editor screen's larger card is
<x-content-editor.type-badge>.

type       A ContentEditorType case or its slug ('markdown', 'html', ...).
           Nothing is rendered when it is null or not a known type.
showLabel  Print the label next to the icon. Default false.

Other attributes (class, ...) are merged onto the outer span.
--}}

@props([
    'type' => null,
    'showLabel' => false,
])

@php
    $editorType = $type instanceof \App\Enums\ContentEditorType
        ? $type
        : (is_string($type) ? \App\Enums\ContentEditorType::tryFromSlug($type) : null);
@endphp

@if ($editorType)
    @php($editorTypeLabel = __($editorType->translationKey()))
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-xs align-middle']) }}
          title="{{ $editorTypeLabel }}"
          data-editor-type="{{ $editorType->slug() }}">
        <i class="{{ $editorType->iconClass() }} shrink-0" aria-hidden="true"></i>
        @if ($showLabel)
            <span>{{ $editorTypeLabel }}</span>
        @else
            <span class="sr-only">{{ $editorTypeLabel }}</span>
        @endif
    </span>
@endif
