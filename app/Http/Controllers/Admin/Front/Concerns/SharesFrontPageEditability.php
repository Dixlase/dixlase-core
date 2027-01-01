<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3, as
 *       published by the Free Software Foundation, together with the
 *       Dixlase Plugin and Theme Exception (see
 *       LICENSE-EXCEPTIONS for full exception terms); or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *       (see LICENSE-COMMERCIAL, or contact info@dixlase.org).
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the AGPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Http\Controllers\Admin\Front\Concerns;

use App\Enums\Permission;
use App\Helpers\AdminHelper;
use App\Services\PermissionService;
use Illuminate\Support\Facades\View;

/**
 * Tells the front page screens whether the member may change the front page.
 *
 * Who may open the screens comes from the `front` role settings, but every
 * front page action (create, save, reset, publish or discard a file change,
 * and restore, protect or annotate a revision) also requires
 * Permission::SETTINGS_BASE. A site whose role settings let a member below
 * that in would otherwise show them forms and buttons that are always
 * refused (#1537). `menuEditable` is what the save button, the revision
 * components and the view-only notice already read, so narrowing it here
 * puts those screens into their view-only state.
 */
trait SharesFrontPageEditability
{
    /**
     * Whether the signed-in member may change the front page.
     */
    protected function memberMayChangeFrontPage(): bool
    {
        return AdminHelper::canEditMenu('front')
            && PermissionService::can(Permission::SETTINGS_BASE);
    }

    /**
     * Share the answer with the views as `menuEditable`.
     *
     * CheckMenuAccess shares the menu-level answer before the controller
     * runs; this replaces it with the stricter one.
     */
    protected function shareFrontPageEditability(): bool
    {
        $editable = $this->memberMayChangeFrontPage();
        View::share('menuEditable', $editable);

        return $editable;
    }
}
