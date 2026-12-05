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

@extends('layouts.admin')

@section('content')
<div class="mx-auto">
    <form id="security-session-form" method="POST" action="{{ route('admin.settings.security.session.update') }}">
        @csrf
        
        <x-security.session-settings
            :sessionLifetime="$settings['session_lifetime']"
            :sessionEncrypt="$settings['session_encrypt'] == '1'"
        />

        {{-- Re-authentication window (#1148) --}}
        <section>
            <h2>{{ __('admin/settings/security/session.recent_auth') }}</h2>
            <p>{{ __('admin/settings/security/session.recent_auth_description') }}</p>

            <fieldset>
                <legend>{{ __('admin/settings/security/session.recent_auth_minutes') }}</legend>

                <div class="flex items-center space-x-3 mt-2">
                    <x-form-text
                        id="recent_auth_minutes"
                        name="recent_auth_minutes"
                        type="number"
                        :min="\App\Services\Security\RecentAuthentication::MIN_MINUTES"
                        :max="\App\Services\Security\RecentAuthentication::MAX_MINUTES"
                        :value="old('recent_auth_minutes', $settings['recent_auth_minutes'])"
                        class="input-common input-sm"
                        aria-describedby="recent_auth_minutes_unit recent_auth_minutes_help"
                    />
                    <span id="recent_auth_minutes_unit" class="text-sm text-gray-700 dark:text-gray-300">
                        {{ __('common.minutes') }}
                    </span>
                </div>

                <x-form-error name="recent_auth_minutes" />
                <p id="recent_auth_minutes_help">{{ __('admin/settings/security/session.recent_auth_minutes_help', ['min' => \App\Services\Security\RecentAuthentication::MIN_MINUTES, 'max' => \App\Services\Security\RecentAuthentication::MAX_MINUTES]) }}</p>
            </fieldset>
        </section>

    </form>
</div>
@endsection

@section('save')
    <x-admin.save-button
        id_confirmation="confirmationModal"
        :label="__('common.save')"
        :title="__('common.save_confirmation_title')"
        :message="__('common.save_confirmation_message')"
        :confirm_label="__('common.save')"
        :cancel_label="__('common.cancel')"
        form="security-session-form"
    />
@endsection
