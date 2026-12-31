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

@props([
    'file',
])

@php
    // See components/admin/save-button.blade.php for the CheckMenuAccess contract.
    $viewOnly = ! ($menuEditable ?? true);
    $tooltipText = $viewOnly ? __('common.view_only_action_disabled') : '';
@endphp

<div class="media-card"
     data-media-card-id="{{ $file->id }}"
     :class="cardClasses({{ $file->id }})"
     @click.capture="handleCardClick({{ $file->id }}, $event)">
    <div x-show="selectionMode" x-cloak class="media-card__select">
        <span class="media-card__check-circle"
              :class="isSelected({{ $file->id }}) ? 'media-card__check-circle--checked' : ''">
            <i x-show="isSelected({{ $file->id }})" class="fas fa-check" aria-hidden="true"></i>
        </span>
    </div>
    <div class="media-card__preview">
        <a href="{{ route('admin.media.preview', $file->id) }}" target="_blank" aria-label="{{ __('admin/media/index.preview') }} {{ $file->name }}">
            @if(in_array($file->type, ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml']))
                <img src="{{ $file->publicUrl() }}" 
                     alt="{{ $file->name }}" 
                     class="media-card__image">
            @else
                <div class="media-card__placeholder">
                    <i class="fas fa-file-alt" aria-hidden="true"></i>
                </div>
            @endif
        </a>
    </div>

    <div class="media-card__content">
        <h3 class="media-card__title">
            <a href="{{ route('admin.media.preview', $file->id) }}"
               target="_blank">{{ $file->name }}</a>
        </h3>

        <div class="media-card__meta">
            <span class="media-card__type">{{ $file->type }}</span>
            @if($file->formatted_file_size)
                <span class="media-card__size">{{ $file->formatted_file_size }}</span>
            @endif
            @if($file->formatted_dimensions)
                <span class="media-card__dimensions">{{ $file->formatted_dimensions }}</span>
            @endif
            @if($file->member)
                <span class="media-card__uploader">{{ $file->member->display_name }}</span>
            @endif
            <x-ui-datetime :value="$file->created_at" format="Y/m/d" class="media-card__date" />
        </div>

        @if($file->tags->isNotEmpty())
            <ul class="media-card__tags" aria-label="{{ __('admin/media/tags.label') }}">
                @foreach($file->tags as $tag)
                    <li>
                        <a href="{{ route('admin.media.index', ['tag' => $tag->id]) }}"
                           class="media-card__tag"
                           title="{{ __('admin/media/tags.list.show_files', ['name' => $tag->name]) }}"
                           aria-label="{{ __('admin/media/tags.list.show_files', ['name' => $tag->name]) }}">
                            <i class="fas fa-tag" aria-hidden="true"></i>
                            <span>{{ $tag->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="media-card__actions">
            <button type="button" 
                    class="action-btn action-btn--copy"
                    title="{{ __('common.copy') }} URL" 
                    aria-label="{{ __('common.copy') }} URL: {{ $file->name }}"
                    data-media-url="{{ $file->publicUrl() }}"
                    @click="copyMediaUrlFrom($el)">
                <i class="fas fa-copy" aria-hidden="true"></i>
            </button>

            <a href="{{ route('admin.media.download', $file->id) }}" 
               class="action-btn action-btn--download"
               title="{{ __('admin/media/index.download') }}" 
               aria-label="{{ __('admin/media/index.download') }} {{ $file->name }}">
                <i class="fas fa-download" aria-hidden="true"></i>
            </a>

            <a href="{{ route('admin.media.preview', $file->id) }}" 
               target="_blank" 
               class="action-btn action-btn--preview"
               title="{{ __('admin/media/index.preview') }}" 
               aria-label="{{ __('admin/media/index.preview') }} {{ $file->name }}">
                <i class="fas fa-eye" aria-hidden="true"></i>
            </a>

            @if($mediaDeletable ?? false)
            <button type="button"
                    @if($viewOnly) disabled @endif
                    class="action-btn action-btn--delete disabled:opacity-50 disabled:cursor-not-allowed"
                    title="{{ $viewOnly ? $tooltipText : __('admin/media/index.delete') }}"
                    aria-label="{{ __('admin/media/index.delete') }} {{ $file->name }}"
                    data-media-id="{{ $file->id }}"
                    data-media-name="{{ $file->name }}"
                    @click="openDeleteModalFrom($el)">
                <i class="fas fa-trash-alt" aria-hidden="true"></i>
            </button>
            @endif
        </div>
    </div>
</div>

