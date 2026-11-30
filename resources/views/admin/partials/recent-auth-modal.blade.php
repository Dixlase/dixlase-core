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

{{-- Ask for the recent confirmation in place (#1126). The admin script opens
     this before a guarded operation and carries on with the operation once
     the member has confirmed. See resources/src/admin/js/recent-auth.js. --}}
<x-ui-modal
    id="recentAuthModal"
    :title="__('admin/recent-auth.title')"
    :message="__('admin/recent-auth.description', ['minutes' => \App\Services\Security\RecentAuthentication::defaultMinutes()])"
    iconType="info"
>
    <div x-data="recentAuthModal" class="mt-4 space-y-4 text-left"
        data-route-check="{{ route('admin.recent-auth.check') }}"
        data-route-password="{{ route('admin.recent-auth.password') }}"
        data-route-passkey-options="{{ route('admin.recent-auth.passkey.options') }}"
        data-route-passkey-verify="{{ route('admin.recent-auth.passkey.verify') }}"
        data-trans-passkey-failed="{{ __('admin/recent-auth.passkey_failed') }}"
        data-trans-passkey-cancelled="{{ __('admin/recent-auth.passkey_cancelled') }}"
        data-trans-error="{{ __('admin/recent-auth.error') }}">

        {{-- Drawn like the flash error; divs, not a p, which the modal's message styles recolour. --}}
        <div x-show="error" role="alert"
            class="p-4 rounded-lg bg-red-50 dark:bg-red-900 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-times-circle text-red-500 dark:text-red-400 text-sm"></i>
                </div>
                <div class="ml-2 flex-1 font-medium" x-text="error"></div>
            </div>
        </div>

        <form x-show="hasPassword" data-recent-auth-skip @submit.prevent="confirmPassword" class="space-y-4">
            <div>
                <x-form-label for="recent-auth-modal-password" :text="__('admin/recent-auth.password_label')" />
                <x-form-text id="recent-auth-modal-password" name="password" type="password"
                    autocomplete="current-password" xModel="password" :showPasswordToggle="true" class="w-full" />
            </div>
            <x-form-button type="submit" variant="primary" class="w-full justify-center"
                xDisabled="loading" :label="__('admin/recent-auth.submit')" />
        </form>

        <p x-show="showOr" class="text-center text-sm text-gray-500 dark:text-gray-400">{{ __('admin/recent-auth.or') }}</p>

        <div x-show="hasPasskey">
            <x-form-button type="button" variant="secondary" class="w-full justify-center"
                icon="fas fa-fingerprint" xClick="usePasskey" xDisabled="loading"
                :label="__('admin/recent-auth.use_passkey')" />
        </div>

        <p x-show="noMethod" class="text-sm text-yellow-700 dark:text-yellow-300">{{ __('admin/recent-auth.no_method') }}</p>

    </div>

    <x-slot:footer>
        <x-form-button
            type="button"
            variant="secondary"
            icon="fas fa-times"
            :label="__('admin/recent-auth.cancel')"
            @click="close()"
        />
    </x-slot:footer>
</x-ui-modal>
