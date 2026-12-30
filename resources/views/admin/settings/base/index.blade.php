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

@section('content')
<div class="mx-auto">

    <!-- 設定カード -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 mb-8">
        <!-- サイト設定 -->
        <a href="{{ route('admin.settings.base.site') }}" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition-shadow border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center">
                    <i class="fas fa-globe text-blue-500 text-xl mr-3"></i>
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ __('admin/settings/base/index.nav.site') }}</h3>
                </div>
                <i class="fas fa-chevron-right text-gray-400"></i>
            </div>
            <div class="text-sm text-gray-600 dark:text-gray-400">
                <p class="truncate">{{ $appName }}</p>
                <p class="text-xs mt-1">{{ __('admin/settings/base/index.locale') }}: {{ $locale }} / {{ $timezone }}</p>
            </div>
        </a>

        <!-- 管理画面設定 -->
        @if($subPageVisible['admin'] ?? true)
        <a href="{{ route('admin.settings.base.admin') }}" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition-shadow border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center">
                    <i class="fas fa-cog text-purple-500 text-xl mr-3"></i>
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ __('admin/settings/base/index.nav.admin') }}</h3>
                </div>
                <i class="fas fa-chevron-right text-gray-400"></i>
            </div>
            <div class="text-sm text-gray-600 dark:text-gray-400">
                <p>{{ __('admin/settings/base/index.admin_url') }}: /{{ $adminUrl }}</p>
                <p class="text-xs mt-1">
                    SSL:
                    @if($forceSsl)
                        <span class="text-green-600 dark:text-green-400">{{ __('common.enabled') }}</span>
                    @else
                        <span class="text-gray-500">{{ __('common.disabled') }}</span>
                    @endif
                </p>
            </div>
        </a>
        @else
        <div class="block p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
            <div class="flex items-center mb-3">
                <i class="fas fa-cog text-purple-500 text-xl mr-3"></i>
                <h3 class="font-semibold text-gray-900 dark:text-white">{{ __('admin/settings/base/index.nav.admin') }}</h3>
            </div>
            <div class="text-sm text-gray-600 dark:text-gray-400">
                <p>{{ __('admin/settings/base/index.admin_url') }}: /{{ $adminUrl }}</p>
                <p class="text-xs mt-1">
                    SSL:
                    @if($forceSsl)
                        <span class="text-green-600 dark:text-green-400">{{ __('common.enabled') }}</span>
                    @else
                        <span class="text-gray-500">{{ __('common.disabled') }}</span>
                    @endif
                </p>
                <p class="text-xs mt-2 text-blue-500 dark:text-blue-400">
                    <i class="fas fa-info-circle mr-1"></i>{{ __('admin/settings/base/index.auto_configured') }}
                </p>
            </div>
        </div>
        @endif

        <!-- メール設定 -->
        <a href="{{ route('admin.settings.base.mail') }}" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition-shadow border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center">
                    <i class="fas fa-envelope text-green-500 text-xl mr-3"></i>
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ __('admin/settings/base/index.nav.mail') }}</h3>
                </div>
                <i class="fas fa-chevron-right text-gray-400"></i>
            </div>
            <div class="text-sm">
                <p class="text-gray-600 dark:text-gray-400">{{ __('admin/settings/base/index.mailer') }}: {{ $mailMailer }}</p>
                @if($mailTestComplete)
                    <span class="inline-flex items-center text-green-600 dark:text-green-400 text-xs mt-1">
                        <i class="fas fa-check-circle mr-1"></i>{{ __('admin/settings/base/index.mail_test_complete') }}
                    </span>
                @else
                    <span class="inline-flex items-center text-yellow-600 dark:text-yellow-400 text-xs mt-1">
                        <i class="fas fa-exclamation-triangle mr-1"></i>{{ __('admin/settings/base/index.mail_test_required') }}
                    </span>
                @endif
            </div>
        </a>

        <!-- メンテナンス設定 -->
        <a href="{{ route('admin.settings.base.maintenance') }}" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition-shadow border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center">
                    <i class="fas fa-tools text-orange-500 text-xl mr-3"></i>
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ __('admin/settings/base/index.nav.maintenance') }}</h3>
                </div>
                <i class="fas fa-chevron-right text-gray-400"></i>
            </div>
            <div class="text-sm">
                @if($maintenanceMode)
                    <span class="inline-flex items-center text-orange-600 dark:text-orange-400">
                        <i class="fas fa-exclamation-circle mr-1"></i>{{ __('admin/settings/base/index.maintenance_active') }}
                    </span>
                @else
                    <span class="inline-flex items-center text-gray-500">
                        <i class="fas fa-check-circle mr-1"></i>{{ __('admin/settings/base/index.maintenance_inactive') }}
                    </span>
                @endif
            </div>
        </a>

        <!-- モード設定 -->
        <a href="{{ route('admin.settings.base.mode') }}" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition-shadow border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center">
                    <i class="fas fa-sliders-h text-indigo-500 text-xl mr-3"></i>
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ __('admin/settings/base/index.nav.mode') }}</h3>
                </div>
                <i class="fas fa-chevron-right text-gray-400"></i>
            </div>
            <div class="text-sm">
                <span class="inline-flex items-center gap-1.5">
                    <i class="{{ $adminMode->iconClass() }} {{ $adminMode->isSimple() ? 'text-blue-500' : 'text-gray-500' }}"></i>
                    <span class="text-gray-700 dark:text-gray-300">
                        {{ __('admin/settings/base/mode.current_mode') }}:
                        @if($adminMode->isSimple())
                            <span class="font-medium text-blue-600 dark:text-blue-400">{{ __('admin/settings/base/mode.simple_mode') }}</span>
                        @else
                            <span class="font-medium text-gray-600 dark:text-gray-400">{{ __('admin/settings/base/mode.advanced_mode') }}</span>
                        @endif
                    </span>
                </span>
            </div>
        </a>

        <!-- コンテンツエディター設定 -->
        @if($subPageVisible['editor'] ?? true)
        <a href="{{ route('admin.settings.base.editor') }}" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition-shadow border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center">
                    <i class="fas fa-pen-nib text-teal-500 text-xl mr-3"></i>
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ __('admin/settings/base/index.nav.editor') }}</h3>
                </div>
                <i class="fas fa-chevron-right text-gray-400"></i>
            </div>
            <div class="text-sm text-gray-600 dark:text-gray-400">
                @if($preferredEditorName)
                    <p>GUI: {{ $preferredEditorName }}</p>
                @else
                    <span class="inline-flex items-center text-gray-500">
                        <i class="fas fa-minus-circle mr-1"></i>{{ __('admin/settings/base/index.no_gui_editor') }}
                    </span>
                @endif
            </div>
        </a>
        @endif

        <!-- Content settings -->
        @if($subPageVisible['content'] ?? true)
        <a href="{{ route('admin.settings.base.content') }}" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition-shadow border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center">
                    <i class="fas fa-history text-cyan-500 text-xl mr-3"></i>
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ __('admin/settings/base/index.nav.content') }}</h3>
                </div>
                <i class="fas fa-chevron-right text-gray-400"></i>
            </div>
            <div class="text-sm text-gray-600 dark:text-gray-400">
                @if($revisionRetentionCount > 0)
                    <p>{{ __('admin/settings/base/index.revision_retention', ['count' => $revisionRetentionCount]) }}</p>
                @else
                    <span class="inline-flex items-center text-gray-500">
                        <i class="fas fa-minus-circle mr-1"></i>{{ __('admin/settings/base/index.revision_disabled') }}
                    </span>
                @endif
            </div>
        </a>
        @else
        <div class="block p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
            <div class="flex items-center mb-3">
                <i class="fas fa-history text-cyan-500 text-xl mr-3"></i>
                <h3 class="font-semibold text-gray-900 dark:text-white">{{ __('admin/settings/base/index.nav.content') }}</h3>
            </div>
            <div class="text-sm text-gray-600 dark:text-gray-400">
                @if($revisionRetentionCount > 0)
                    <p>{{ __('admin/settings/base/index.revision_retention', ['count' => $revisionRetentionCount]) }}</p>
                @else
                    <span class="inline-flex items-center text-gray-500">
                        <i class="fas fa-minus-circle mr-1"></i>{{ __('admin/settings/base/index.revision_disabled') }}
                    </span>
                @endif
                <p class="text-xs mt-2 text-blue-500 dark:text-blue-400">
                    <i class="fas fa-info-circle mr-1"></i>{{ __('admin/settings/base/index.auto_configured') }}
                </p>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
