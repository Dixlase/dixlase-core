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

{{-- The two rows simple mode shows for a theme (health + operation), shared by
     the list card and the detail page so the two cannot drift (#1586). --}}
<div class="flex items-center gap-2">
    <span class="text-xs text-gray-500 dark:text-gray-400 w-12 flex-shrink-0"><i class="{{ $card['simpleHealthIcon'] }} mr-1 {{ $card['simpleHealthIconColor'] }}"></i>{{ __('admin/settings/themes/index.badge_labels.health') }}</span>
    <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium {{ $card['simpleHealthBadgeColor'] }}">
        {{ $card['simpleHealthLabel'] }}
    </span>
</div>
<div class="flex items-center gap-2">
    <span class="text-xs text-gray-500 dark:text-gray-400 w-12 flex-shrink-0"><i class="{{ $card['simpleOperationIcon'] }} mr-1 {{ $card['simpleOperationIconColor'] }}"></i>{{ __('admin/settings/themes/index.badge_labels.operation') }}</span>
    <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium {{ $card['simpleOperationBadgeColor'] }}">
        {{ $card['simpleOperationLabel'] }}
    </span>
</div>
