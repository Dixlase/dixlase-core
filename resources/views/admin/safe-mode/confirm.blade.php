{{--
This file is part of Dixlase.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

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
--}}

{{-- The confirmation a ?safe= link leads to (SafeMode middleware). Plain on
     purpose: a form and a link, no script and nothing from a plugin, so it
     works while the admin panel is broken. --}}
@extends('layouts.auth')

@section('title', __('admin/safe-mode.confirm_title'))
@section('icon')
["fas fa-life-ring"]
@endsection
@section('header', __('admin/safe-mode.confirm_title'))
@section('description', __('admin/safe-mode.confirm_description'))

@section('content')
    <div class="space-y-6">
        <ul class="space-y-3">
            @foreach ($modes as $mode)
                <li class="flex items-start gap-3 rounded-lg border border-gray-200 dark:border-gray-700 p-3">
                    <i class="{{ $mode->iconClass() }} mt-1 text-gray-500 dark:text-gray-400" aria-hidden="true"></i>
                    <div>
                        <div class="font-medium text-gray-800 dark:text-gray-100">{{ __('admin/safe-mode.'.$mode->value.'_label') }}</div>
                        <div class="text-sm text-gray-600 dark:text-gray-300">{{ __('admin/safe-mode.'.$mode->value.'_description') }}</div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="space-y-3">
            <form method="POST" action="{{ route('admin.safe-mode.enable') }}">
                @csrf
                <x-form-button type="submit" variant="warning" class="w-full justify-center"
                    icon="fas fa-life-ring" :label="__('admin/safe-mode.enable')" />
            </form>

            {{-- Cancel sits right under the button, as large: leaving without
                 turning anything on is the safe choice. --}}
            <x-form-button type="link" :href="$returnUrl" variant="secondary" class="w-full justify-center"
                icon="fas fa-times" :label="__('admin/safe-mode.cancel')" />
        </div>
    </div>
@endsection
