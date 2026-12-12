{{--
This file is part of Dixlase.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

@api Available for plugins/themes as <x-content-editor.public-url />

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
The content's URL, shown under the preview button of a content editor.

The label reads "Public URL" while the saved content is on the site and
"URL when published" otherwise. The URL is shown whole, wrapped where it
has to be, with a button that copies it and, while it answers, a link that
opens it. It follows the slug field as it is typed, so new content, a
draft or a scheduled item can be checked and quoted before it is
published. With an empty slug it says that one is made on save; when a
visible item's address changes, it says that saving changes the URL.

template     The URL with `placeholder` in place of the path, e.g.
             route('blog.show', ['slug' => $placeholder])
placeholder  The stand-in inside `template` (URL-safe)
slugInput    id of the slug field
slug         The slug the form holds now (old() input included)
savedSlug    The slug as saved; '' for new content
visible      Whether the saved content is on the site now
prefixInput  id of a field whose value adds a path before the slug, such
             as a parent page (optional)
prefixes     Map of that field's value => path before the slug
prefix       That field's value in the form now
savedPrefix  That field's value as saved
label        Overrides the "Public URL" label (optional)
plannedLabel Overrides the "URL when published" label (optional)
emptyNote    Overrides the note shown while the slug is empty (optional)
--}}

@props([
    'template',
    'placeholder' => 'dixlase-public-url-path',
    'slugInput' => 'slug',
    'slug' => '',
    'savedSlug' => '',
    'visible' => false,
    'prefixInput' => null,
    'prefixes' => [],
    'prefix' => '',
    'savedPrefix' => '',
    'label' => null,
    'plannedLabel' => null,
    'emptyNote' => null,
])

@php
    $currentSlug = trim((string) $slug);
    $savedSlugValue = (string) $savedSlug;
    $prefixValue = (string) ($prefix ?? '');
    $savedPrefixValue = (string) ($savedPrefix ?? '');
    $prefixMap = collect((array) $prefixes)->map(fn ($path): string => trim((string) $path, '/'))->all();
    $isVisible = (bool) $visible;

    $prefixPath = $prefixMap[$prefixValue] ?? '';
    $path = $prefixPath === '' ? $currentSlug : $prefixPath.'/'.$currentSlug;
    $encodedPath = implode('/', array_map('rawurlencode', explode('/', $path)));
    $currentUrl = $currentSlug === '' ? '' : str_replace($placeholder, $encodedPath, (string) $template);

    $isSaved = $currentSlug === $savedSlugValue && $prefixValue === $savedPrefixValue;
    $canOpen = $isVisible && $currentUrl !== '' && $isSaved;
    $changesOnSave = $isVisible && $currentUrl !== '' && ! $isSaved;

    $labelText = $isVisible
        ? ($label ?? __('components/content-editor.public_url_label'))
        : ($plannedLabel ?? __('components/content-editor.planned_url_label'));
@endphp

<div {{ $attributes->class(['mt-3']) }}
     x-data="contentPublicUrl"
     data-template="{{ $template }}"
     data-placeholder="{{ $placeholder }}"
     data-slug-input="{{ $slugInput }}"
     data-slug="{{ $currentSlug }}"
     data-saved-slug="{{ $savedSlugValue }}"
     data-visible="{{ $isVisible ? '1' : '0' }}"
     @if (filled($prefixInput))
     data-prefix-input="{{ $prefixInput }}"
     data-prefixes="{{ json_encode((object) $prefixMap, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"
     data-prefix="{{ $prefixValue }}"
     data-saved-prefix="{{ $savedPrefixValue }}"
     @endif
>
    <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $labelText }}</p>

    {{-- The whole URL, wrapped where it has to be; the buttons stay at its top. --}}
    <p class="mt-1 flex min-w-0 items-start gap-2 text-xs" x-show="hasUrl" @if ($currentUrl === '') x-cloak @endif>
        <span class="min-w-0 flex-1 break-all text-gray-600 dark:text-gray-400" x-text="url">{{ $currentUrl }}</span>
        {{-- Only a URL that answers is written as a link; the script sets
             it as the slug changes, while the link is hidden. --}}
        <a @if ($canOpen) href="{{ $currentUrl }}" @endif :href="url" target="_blank" rel="noopener"
           x-show="canOpen" @unless ($canOpen) x-cloak @endunless
           class="shrink-0 text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300"
           title="{{ __('components/content-editor.public_url_open') }}"
           aria-label="{{ __('components/content-editor.public_url_open') }}">
            <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
        </a>
        <button type="button"
                @click="copy"
                class="shrink-0 text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200"
                title="{{ __('components/content-editor.public_url_copy') }}"
                aria-label="{{ __('components/content-editor.public_url_copy') }}">
            <i x-show="!copied" class="fas fa-copy" aria-hidden="true"></i>
            <i x-show="copied" x-cloak class="fas fa-check text-green-600 dark:text-green-400" aria-hidden="true"></i>
            <span x-show="copied" x-cloak class="sr-only" role="status">{{ __('components/content-editor.public_url_copied') }}</span>
        </button>
    </p>

    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-show="!hasUrl" @if ($currentUrl !== '') x-cloak @endif>
        {{ $emptyNote ?? __('components/content-editor.public_url_from_title') }}
    </p>
    <p class="mt-1 text-xs text-amber-700 dark:text-amber-300" x-show="changesOnSave" @unless ($changesOnSave) x-cloak @endunless>
        {{ __('components/content-editor.public_url_changes_on_save') }}
    </p>
</div>
