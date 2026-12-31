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

{{-- The front page reset confirmation and the form it submits, shared by
     the master and edit screens so both say the same thing (#1538). The
     including view shows it only to a member who may change the page. --}}
<x-ui-modal
    id="resetFrontPageModal"
    :title="__('admin/front.reset.confirm_title')"
    :message="__('admin/front.reset.confirm')"
    :confirm-label="__('admin/front.reset.button')"
    :cancel-label="__('common.cancel')"
    icon-type="danger"
    confirm-color="red"
    form="front-page-reset-form"
/>

<form id="front-page-reset-form"
      action="{{ route('admin.front.destroy') }}"
      method="POST"
      style="display: none;">
    @csrf
    @method('DELETE')
</form>
