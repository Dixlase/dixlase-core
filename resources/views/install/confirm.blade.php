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

@extends('layouts.install')

@section('title', __('install/confirm.confirm_title'))
@section('header', __('install/confirm.confirm_header'))
@section('description', __('install/confirm.confirm_message'))

@section('content')

{{-- Interrupted previous run (see InstallRunLock) --}}
@if(session('warning'))
    <aside class="bg-amber-100 dark:bg-amber-900/20 border border-amber-400 dark:border-amber-800 text-amber-800 dark:text-amber-200 px-4 py-3 rounded mb-6" role="status" aria-labelledby="install-warning-heading">
        <div class="flex">
            <div class="py-1" aria-hidden="true">
                <svg class="fill-current h-6 w-6 text-amber-500 dark:text-amber-400 mr-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                    <path d="M10 1.5l9 16H1l9-16zM9 8v4h2V8H9zm0 6v2h2v-2H9z"/>
                </svg>
            </div>
            <div>
                <p id="install-warning-heading" class="text-sm">{{ session('warning') }}</p>
            </div>
        </div>
    </aside>
@endif

{{-- Error display section --}}
@if(session('error'))
    <aside class="bg-red-100 dark:bg-red-900/20 border border-red-400 dark:border-red-800 text-red-700 dark:text-red-300 px-4 py-3 rounded mb-6" role="alert" aria-labelledby="error-heading">
        <div class="flex">
            <div class="py-1" aria-hidden="true">
                <svg class="fill-current h-6 w-6 text-red-500 dark:text-red-400 mr-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                    <path d="M2.93 17.07A10 10 0 1 1 17.07 2.93 10 10 0 0 1 2.93 17.07zm12.73-1.41A8 8 0 1 0 4.34 4.34a8 8 0 0 0 11.32 11.32zM9 11V9h2v6H9v-4zm0-6h2v2H9V5z"/>
                </svg>
            </div>
            <div>
                <p id="error-heading" class="font-bold">{{ __('install/error.installation_failed') }}</p>
                <p class="text-sm">{{ session('error') }}</p>
                @if(session('error_details'))
                    <details class="mt-2">
                        <summary class="cursor-pointer text-sm font-medium">{{ __('install/error.technical_details') }}</summary>
                        <pre class="mt-2 text-xs bg-red-50 dark:bg-red-900/30 p-2 rounded border dark:border-red-800 overflow-x-auto">{{ session('error_details') }}</pre>
                    </details>
                @endif
            </div>
        </div>
    </aside>
@endif

@php
    // ✅ `force_ssl` に応じてプロトコルを決定
    $protocol = $data['force_ssl'] ? 'https://' : 'http://';

    // ✅ `app_url` にプロトコルを適用
    $fullAppUrl = $protocol . rtrim($data['app_url'], '/');

    // ✅ `admin_url` にプロトコルとベースURLを適用
    $fullAdminUrl = $fullAppUrl . '/' . ltrim($data['admin_url'], '/');
@endphp

<!-- 設定確認セクション -->
<section aria-labelledby="settings-review-heading" class="bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 p-4 rounded-lg mb-6 space-y-4 h-96 overflow-auto">
    <h2 id="settings-review-heading" class="sr-only">{{ __('install/confirm.settings_review') }}</h2>
    
    <!-- 基本設定 -->
    <article aria-labelledby="basic-settings-heading">
        <h3 id="basic-settings-heading" class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">{{ __('install/confirm.basic_settings') }}</h3>
        <ul class="space-y-1 text-gray-700 dark:text-gray-300">
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/confirm.site_name') }}:</strong> {{ $data['site_name'] }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step1.admin_account_name') }}:</strong> {{ $data['admin_account_name'] }}</li>
            @if(!empty($data['admin_display_name']))
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step1.admin_display_name') }}:</strong> {{ $data['admin_display_name'] }}</li>
            @endif
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/confirm.admin_email') }}:</strong> {{ $data['admin_email'] }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/confirm.admin_password') }}:</strong> <span class="text-gray-500 dark:text-gray-400">●●●●●</span></li>
        </ul>
    </article>

    <!-- アプリケーション設定 -->
    <article aria-labelledby="app-settings-heading">
        <h3 id="app-settings-heading" class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">{{ __('install/confirm.app_settings') }}</h3>
        <ul class="space-y-1 text-gray-700 dark:text-gray-300">
            <!-- ✅ アプリケーションURL（SSL反映） -->
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step2.app_url') }}:</strong> {{ $fullAppUrl }}</li>
            <!-- ✅ SSL設定 -->
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step2.force_ssl') }}:</strong> {{ $data['force_ssl'] ? __('install/common.enabled') : __('install/common.disabled') }}</li>
            <!-- ✅ 管理画面URL-->
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step2.admin_url') }}:</strong> {{ url($data['admin_url']) }}</li>
            @if(($data['install_mode'] ?? 0) != 0)
            {{-- Advanced mode: the environment and debug mode were chosen by hand,
                 so show them here. Easy mode lists them under the auto-configured items. --}}
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step2.app_env') }}:</strong> {{ __('install/step2.app_env_options.'.($data['app_env'] ?? 'production')) }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step2.app_debug') }}:</strong> {{ ! empty($data['app_debug']) ? __('install/common.enabled') : __('install/common.disabled') }}</li>
            @endif
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step2.timezone.label') }}:</strong> {{ $data['app_timezone'] ?? config('app.timezone') }}</li>
        </ul>
    </article>

    <!-- データベース設定 -->
    <article aria-labelledby="database-settings-heading">
        <h3 id="database-settings-heading" class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">{{ __('install/confirm.datasite_settings') }}</h3>
        <ul class="space-y-1 text-gray-700 dark:text-gray-300">
            <!-- ✅ DB情報 -->
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/confirm.db_connection') }}:</strong> {{ ucfirst($data['db_connection']) }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/confirm.db_host') }}:</strong> {{ $data['db_host'] }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/confirm.db_port') }}:</strong> {{ $data['db_port'] }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/confirm.db_name') }}:</strong> {{ $data['db_database'] }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/confirm.db_user') }}:</strong> {{ $data['db_username'] }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/confirm.db_password') }}:</strong> <span class="text-gray-500 dark:text-gray-400">●●●●●</span></li>
        </ul>
    </article>

    <!-- メール設定 -->
    <article aria-labelledby="mail-settings-heading">
        <h3 id="mail-settings-heading" class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">{{ __('install/confirm.mail_settings') }}</h3>
        <ul class="space-y-1 text-gray-700 dark:text-gray-300">
            <!-- ✅ メールサーバー設定 -->
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('mail-server/config.server_settings.mailer') }}:</strong> {{ $data['mail_mailer'] ?? '' }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('mail-server/config.server_settings.mail_host') }}:</strong> {{ $data['mail_host'] ?? '' }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('mail-server/config.server_settings.mail_port') }}:</strong> {{ $data['mail_port'] ?? '' }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('mail-server/config.server_settings.mail_username') }}:</strong> {{ $data['mail_username'] ?? '' }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('mail-server/config.server_settings.mail_password') }}:</strong> <span class="text-gray-500 dark:text-gray-400">{{ !empty($data['mail_password']) ? '●●●●●' : '' }}</span></li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('mail-server/config.server_settings.mail_encryption') }}:</strong> {{ $data['mail_encryption'] ?? '' }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('mail-server/config.server_settings.mail_from_address') }}:</strong> {{ $data['mail_from_address'] ?? '' }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('mail-server/config.server_settings.mail_from_name') }}:</strong> {{ $data['mail_from_name'] ?? '' }}</li>
            
            <!-- メールテスト結果 -->
            @if(!empty($data['mail_mailer']))
                <li class="mt-3 pt-3 border-t border-gray-300 dark:border-gray-600">
                    <strong class="text-gray-900 dark:text-gray-100">{{ __('install/step4.mail_test.title') }}:</strong>
                    <div class="ml-4 mt-2 space-y-1">
                        <!-- 接続テスト -->
                        <div class="flex items-center">
                            @if($mailTestStatus['connection_tested'])
                                <span class="text-green-600 dark:text-green-400">✅</span>
                                <span class="ml-2 text-gray-700 dark:text-gray-300">{{ __('install/step4.mail_test_advanced.connection_test') }}</span>
                                @if($mailTestStatus['connection_test_date'])
                                    <span class="ml-2 text-sm text-gray-500 dark:text-gray-400">({{ $mailTestStatus['connection_test_date'] }})</span>
                                @endif
                            @else
                                <span class="text-gray-400 dark:text-gray-500">⚪</span>
                                <span class="ml-2 text-gray-500 dark:text-gray-400">{{ __('install/step4.mail_test_advanced.connection_test') }} - {{ __('install/common.not_executed') }}</span>
                            @endif
                        </div>
                        
                        <!-- 送信テスト -->
                        <div class="flex items-center">
                            @if($mailTestStatus['send_tested'])
                                <span class="text-green-600 dark:text-green-400">✅</span>
                                <span class="ml-2 text-gray-700 dark:text-gray-300">{{ __('install/step4.mail_test_advanced.send_test') }}</span>
                                @if($mailTestStatus['send_test_date'])
                                    <span class="ml-2 text-sm text-gray-500 dark:text-gray-400">({{ $mailTestStatus['send_test_date'] }})</span>
                                @endif
                            @else
                                <span class="text-gray-400 dark:text-gray-500">⚪</span>
                                <span class="ml-2 text-gray-500 dark:text-gray-400">{{ __('install/step4.mail_test_advanced.send_test') }} - {{ __('install/common.not_executed') }}</span>
                            @endif
                        </div>
                        
                        <!-- 受信確認テスト -->
                        <div class="flex items-center">
                            @if($mailTestStatus['receive_tested'])
                                <span class="text-green-600 dark:text-green-400">✅</span>
                                <span class="ml-2 text-gray-700 dark:text-gray-300">{{ __('install/step4.mail_test_advanced.receive_test') }}</span>
                                @if($mailTestStatus['receive_test_date'])
                                    <span class="ml-2 text-sm text-gray-500 dark:text-gray-400">({{ $mailTestStatus['receive_test_date'] }})</span>
                                @endif
                            @else
                                <span class="text-gray-400 dark:text-gray-500">⚪</span>
                                <span class="ml-2 text-gray-500 dark:text-gray-400">{{ __('install/step4.mail_test_advanced.receive_test') }} - {{ __('install/common.not_executed') }}</span>
                            @endif
                        </div>
                        
                        <!-- 全体ステータス -->
                        <div class="mt-2 pt-2 border-t border-gray-200 dark:border-gray-600">
                            @if($mailTestStatus['connection_tested'] && $mailTestStatus['send_tested'] && $mailTestStatus['receive_tested'])
                                <span class="text-green-600 dark:text-green-400 font-medium">{{ __('install/step4.mail_test_advanced.three_stage_test_complete') }}</span>
                            @else
                                <span class="text-yellow-600 dark:text-yellow-400 font-medium">{{ __('install/step4.mail_test_advanced.three_stage_test_incomplete') }}</span>
                            @endif
                        </div>
                    </div>
                </li>
            @endif
        </ul>
    </article>

    @if(($data['install_mode'] ?? 0) == 0)
    <!-- かんたんモード: 自動設定された項目 -->
    <article aria-labelledby="auto-configured-heading">
        <h3 id="auto-configured-heading" class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">{{ __('install/mode.auto_configured_title') }}</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">{{ __('install/mode.auto_configured_description') }}</p>
        <ul class="space-y-1 text-gray-700 dark:text-gray-300">
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step2.app_env') }}:</strong> {{ __('install/mode.app_env_production') }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step2.app_debug') }}:</strong> {{ __('install/mode.debug_off') }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step2.admin_url') }}:</strong> /{{ $data['admin_url'] }}</li>
            <li><strong class="text-gray-900 dark:text-gray-100">{{ __('install/step2.force_ssl') }}:</strong> {{ $data['force_ssl'] ? __('install/common.enabled') : __('install/common.disabled') }}</li>
        </ul>
    </article>
    @endif
</section>

<!-- 確認メッセージ -->
<p class="text-center text-gray-700 dark:text-gray-300 mb-4">{!! __('install/confirm.confirm_description') !!}</p>

<!-- インストール実行フォーム -->
<div x-data="installConfirm('installProgressModal')">
    <form action="{{ route('install.confirm.store') }}" method="POST" class="space-y-4"
          @submit="start()">
        @csrf
        <nav aria-label="{{ __('install/common.form_navigation') }}" class="flex justify-center">
            <a href="{{ route('install.mail') }}"
               class="bg-gray-500 dark:bg-gray-600 text-white py-2 px-4 mx-4 rounded-lg hover:bg-gray-600 dark:hover:bg-gray-700 transition"
               :class="backLinkClass()">
                {{ __('install/common.back_button') }}
            </a>
            <button type="submit"
                    :disabled="installing"
                    class="bg-blue-600 dark:bg-blue-500 text-white py-2 px-4 mx-4 rounded-lg hover:bg-blue-700 dark:hover:bg-blue-600 transition font-semibold disabled:opacity-50 disabled:cursor-not-allowed">
                <span x-show="!installing">{{ __('install/confirm.confirm_button') }}</span>
                <span x-show="installing" x-cloak class="flex items-center">
                    <i class="fas fa-spinner fa-spin mr-2"></i>
                    {{ __('install/confirm.installing') }}
                </span>
            </button>
        </nav>
    </form>
</div>

{{-- Installation in progress modal --}}
<x-ui-modal
    id="installProgressModal"
    :title="__('install/confirm.installing')"
    message=""
    iconType="info"
    :dismissible="false"
    :closeOnly="true"
    :centered="true"
>
    <p class="text-sm text-gray-700 dark:text-gray-300 text-center">
        {{ __('install/confirm.installing_description_line1') }}<br>
        {{ __('install/confirm.installing_description_line2') }}
    </p>
    <x-slot:footer>
        <div class="flex items-center justify-center w-full py-1">
            <i class="fas fa-spinner fa-spin text-indigo-500 text-xl"></i>
        </div>
    </x-slot:footer>
</x-ui-modal>
@endsection