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

{{-- The edit screen's reset card. Its button opens the shared
     confirmation in _reset-modal. --}}
<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-red-300 dark:border-red-700/50 p-6">
    <h3 class="text-sm font-semibold text-red-600 dark:text-red-400 mb-2">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        {{ __('admin/front.edit.reset_section_title') }}
    </h3>
    <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
        {{ __('admin/front.edit.reset_description') }}
    </p>
    <x-form-button type="button" variant="danger" size="sm" icon="fas fa-undo"
        @click="$openModal('resetFrontPageModal')">
        {{ __('admin/front.edit.reset_button') }}
    </x-form-button>
</div>
