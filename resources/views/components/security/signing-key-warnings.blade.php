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

<div class="mb-6 rounded-lg border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-900/30 p-4" role="status">
    <div class="flex items-start gap-3">
        <i class="fas fa-triangle-exclamation text-amber-600 dark:text-amber-400 mt-0.5"></i>
        <div class="text-sm text-amber-900 dark:text-amber-100">
            <p class="font-semibold mb-1">{{ __('components/security/signing-key-warnings.title') }}</p>
            <ul class="list-disc ps-5 space-y-1">
                @foreach($warnings as $warning)
                    <li>{{ __('components/security/signing-key-warnings.'.$warning['type'], ['key_id' => $warning['key_id'] ?? '', 'date' => $warning['date'], 'days' => $staleAfterDays]) }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
