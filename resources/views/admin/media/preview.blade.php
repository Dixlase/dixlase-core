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

@extends('layouts.admin')

@php
    // See components/admin/save-button.blade.php for the CheckMenuAccess contract.
    $viewOnly = ! ($menuEditable ?? true);
    $tooltipText = $viewOnly ? __('common.view_only_action_disabled') : '';
    // Deleting needs the media delete permission (editor and above), which is
    // stricter than edit access: members without it get no delete button.
    $mediaDeletable = ($mediaDeletable ?? false);
@endphp

@section('content')
    <div class="container mx-auto p-6">
        <div class="bg-white shadow-md rounded-lg p-6 dark:bg-gray-800">
            @if(in_array($media->type, ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml']))
                <img src="{{ $media->publicUrl() }}" alt="{{ $media->name }}" class="w-full h-auto object-cover rounded">
            @else
                <p class="text-gray-700">{{ __('admin/media/preview.no_preview') }}</p>
            @endif

            <p class="mt-4"><strong>{{ __('common.file_name') }}</strong> {{ $media->name }}</p>
            <p><strong>{{ __('common.file_type') }}</strong> {{ $media->type }}</p>
            @if($media->formatted_file_size)
                <p><strong>{{ __('common.file_size') }}</strong> {{ $media->formatted_file_size }}</p>
            @endif
            @if($media->formatted_dimensions)
                <p><strong>{{ __('common.dimensions') }}</strong> {{ $media->formatted_dimensions }}</p>
            @endif
            <p><strong>{{ __('common.upload_date') }}</strong> <x-ui-datetime :value="$media->created_at" format="full" /></p>
            <p><strong>{{ __('common.uploaded_by') }}</strong> {{ $media->member->display_name ?? __('admin/media/preview.unknown') }}</p>
            
            <!-- Media information edit form -->
            <form id="mediaUpdateForm" action="{{ route('admin.media.update', $media->id) }}" method="POST" class="mt-6 space-y-4">
                @csrf
                @method('PUT')
                
                <div>
                    <label for="caption" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        {{ __('common.caption') }}
                    </label>
                    <input type="text" 
                           id="caption" 
                           name="caption" 
                           value="{{ old('caption', $media->caption) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="{{ __('common.caption_placeholder') }}">
                    @error('caption')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="alt_text" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        {{ __('common.alt_text') }}
                    </label>
                    <input type="text" 
                           id="alt_text" 
                           name="alt_text" 
                           value="{{ old('alt_text', $media->alt_text) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="{{ __('common.alt_text_placeholder') }}">
                    @error('alt_text')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <x-media.tag-input
                        id="mediaTags"
                        :label="__('admin/media/tags.label')"
                        :selected="old('tags', $media->tags->pluck('name')->all())"
                    />
                    {{-- Tells updateMedia() the tags were sent, so an emptied
                         input clears them --}}
                    <input type="hidden" name="tags_submitted" value="1">
                    @error('tags')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    @error('tags.*')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        {{ __('common.description') }}
                    </label>
                    <textarea id="description" 
                              name="description" 
                              rows="4"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                              placeholder="{{ __('common.description_placeholder') }}">{{ old('description', $media->description) }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </form>
            
            <!-- Media URL -->
            <div class="mt-6 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                <h3 class="text-lg font-semibold mb-3 text-gray-900 dark:text-gray-100">{{ __('admin/media/preview.media_url') }}</h3>
                <div class="flex items-center gap-2" x-data="mediaUrlCopy">
                    <input type="text" id="mediaUrl" value="{{ $media->publicUrl() }}" 
                           class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 text-sm" 
                           readonly>
                    <button type="button" @click="copy($event)"
                            data-copied-text="{{ __('common.copied') }}"
                            data-copy-failed-text="{{ __('admin/media/preview.copy_failed') }}"
                            class="bg-green-500 text-white py-2 px-4 rounded-lg hover:bg-green-600 transition dark:bg-green-600 dark:hover:bg-green-700 flex items-center gap-2">
                        <i class="fas fa-copy"></i> {{ __('common.copy') }}
                    </button>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">{{ __('admin/media/preview.url_description') }}</p>
            </div>

            <div class="flex items-center gap-2 mt-4 justify-between">
                <a href="{{ route('admin.media.index') }}" class="bg-gray-500 text-white py-2 px-4 rounded flex items-center gap-2 hover:bg-gray-600 transition dark:bg-gray-600 dark:hover:bg-gray-700">
                    <i class="fas fa-arrow-left"></i> {{ __('common.back') }}
                </a>

                <div class="flex gap-2">
                    <a href="{{ route('admin.media.download', $media->id) }}" class="bg-blue-500 text-white py-2 px-4 rounded flex items-center gap-2 hover:bg-blue-600 transition dark:bg-blue-600 dark:hover:bg-blue-700">
                        <i class="fas fa-download"></i> {{ __('common.download') }}
                    </a>

                    @if($mediaDeletable)
                        <button type="button"
                                @if($viewOnly) disabled @endif
                                @if($viewOnly) title="{{ $tooltipText }}" @endif
                                @click="$openModal('deleteModal')"
                                class="bg-red-500 text-white py-2 px-4 rounded flex items-center gap-2 hover:bg-red-600 transition dark:bg-red-600 dark:hover:bg-red-700 disabled:opacity-50 disabled:cursor-not-allowed">
                            <i class="fas fa-trash-alt"></i> {{ __('common.delete') }}
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($mediaDeletable)
    <!-- Delete form -->
    <form id="deleteMediaForm" action="{{ route('admin.media.delete', $media->id) }}" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>

    <!-- Delete confirmation modal -->
    <x-ui-modal
        id="deleteModal"
        :title="__('admin/media/preview.delete_confirmation')"
        :message="__('admin/media/preview.delete_message')"
        :confirm_label="__('common.delete')"
        :cancel_label="__('common.cancel')"
        icon_type="danger"
        confirm_color="red"
        form="deleteMediaForm"
    />
    @endif
@endsection

{{-- The shared save button asks before saving and guards unsaved edits
     (#777); it also disables itself for members who can only view. --}}
@section('save')
    <x-admin.save-button form="mediaUpdateForm" />
@endsection
