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
    // Shared with every action button on this page + all included card /
    // action partials. See plugins/partials/installed-actions.blade.php
    // for the CheckMenuAccess contract.
    $viewOnly = ! ($menuEditable ?? true);
    $tooltipText = $viewOnly ? __('common.view_only_action_disabled') : '';
@endphp

@section('content')
<div class="mx-auto">
    {{-- Page-level action bar: lives above the section so the section
         header reads as a heading, not a button toolbar. Matches the
         shape of the plugin index page. --}}
    <div class="flex flex-wrap items-center justify-end gap-3 mb-6">
        {{-- Link to update management page (with count badge if updates available) --}}
        <a href="{{ route('admin.settings.systems.updates.index') }}"
           class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
            <i class="fas fa-cloud-arrow-down"></i>
            {{ __('admin/navigation.settings.systems.updates') }}
            @if(count($updatableExtensions) > 0)
                <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-bold bg-blue-600 text-white rounded-full">{{ count($updatableExtensions) }}</span>
            @endif
        </a>

        {{-- Rescan all themes button --}}
        <form action="{{ route('admin.settings.themes.audit-all') }}" method="POST" class="inline-block" id="bulkAuditThemesForm">
            @csrf
            <x-form-button
                type="button"
                :label="__('admin/settings/themes/index.audit.audit_all_button')"
                variant="secondary"
                icon="fas fa-search"
                :disabled="$viewOnly"
                :title="$tooltipText"
                @click="$openModal('bulkAuditThemesModal')"
            />

            <x-ui-modal
                id="bulkAuditThemesModal"
                :title="__('admin/settings/themes/index.audit.audit_all_confirm_title')"
                :message="__('admin/settings/themes/index.audit.audit_all_confirm_message')"
                icon_type="info"
                confirm_color="blue"
                :confirm_label="__('admin/settings/themes/index.audit.audit_all_button')"
                :cancel_label="__('common.cancel')"
                form="bulkAuditThemesForm"
            />
        </form>

        {{-- All update operations are consolidated in the integrated update management page --}}

        <a href="{{ route('admin.settings.themes.add') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors">
            <i class="fas fa-plus mr-2"></i>
            {{ __('admin/settings/themes/index.add_theme') }}
        </a>
    </div>

    {{-- Signing-key trust warnings: an expired certificate, a stale revocation list (#1389) --}}
    <x-security.signing-key-warnings />

    {{-- Installed theme list section --}}
    <section>
        <div class="mb-6">
            <h2 class="mb-0">{{ __('admin/settings/themes/index.installed_heading') }}</h2>
        </div>

        @if($themes->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach ($themeCards as $card)
                    @include('admin.settings.themes.partials.theme-card', ['card' => $card])
                @endforeach
            </div>
        @else
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-12 text-center">
                <div class="max-w-md mx-auto">
                    <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                        <i class="fas fa-palette text-3xl text-gray-400"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">{{ __('admin/settings/themes/index.no_themes') }}</h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-6">{{ __('admin/settings/themes/index.no_themes_description') }}</p>
                    <a href="{{ route('admin.settings.themes.add') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        {{ __('admin/settings/themes/index.add_theme') }}
                    </a>
                </div>
            </div>
        @endif
    </section>

    {{-- Uninstalled theme list section --}}
    {{-- Directories declaring a slug another directory claims get no card (#1576) --}}
    @if(! empty($slugConflicts ?? []))
        <div class="mt-12 space-y-2">
            @foreach ($slugConflicts as $directory => $conflict)
                <x-ui-message
                    type="warning"
                    :message="$conflict['owner'] !== null
                        ? __('admin/settings/themes/index.slug_conflict.owned', ['directory' => $directory, 'slug' => $conflict['slug'], 'owner' => $conflict['owner']])
                        : __('admin/settings/themes/index.slug_conflict.unowned', ['directory' => $directory, 'slug' => $conflict['slug']])"
                />
            @endforeach
        </div>
    @endif

    @if(count($uninstalledThemes ?? []) > 0)
    <section class="mt-12">
        <h2>{{ __('admin/settings/themes/index.uninstalled_heading') }}</h2>
        <p class="text-gray-600 dark:text-gray-400 mb-6">{{ __('admin/settings/themes/index.uninstalled_description') }}</p>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @foreach ($uninstalledThemeCards as $card)
                {{-- Highlight the theme the upload or online download just
                     placed. scroll-margin-top clears the fixed admin bar. --}}
                @php
                    $isJustAdded = ($justAddedThemeDirectory ?? null) !== null && $card['directory'] === $justAddedThemeDirectory;
                @endphp
                <div
                    @if($isJustAdded)
                        id="just-added-theme-{{ $card['directory'] }}"
                        class="scroll-mt-16 ring-2 ring-green-500 dark:ring-green-400 rounded-xl"
                    @endif
                >
                    @include('admin.settings.themes.partials.theme-card', ['card' => $card])
                </div>
            @endforeach
        </div>
    </section>
    @endif
</div>

@endsection

{{-- Audit script --}}
@include('admin.settings.themes.partials.audit-script')
