<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace App\View\Components;

use App\Contracts\Front\FrontRegionRegistry;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Renders a named front region: every view extensions registered for it through
 * FrontRegionRegistry, in priority order.
 *
 * ```blade
 * <x-front-region name="header.actions" placement="desktop" class="flex items-center ml-4" />
 * ```
 *
 * Any other attribute (`class`, `id`, ...) goes on a wrapping `<div>`. The wrapper is
 * only emitted when something rendered, so a theme can give the region spacing or a
 * border without leaving an empty box behind on a site where no extension answers.
 * Without attributes, the contributions are emitted bare.
 */
class FrontRegion extends Component
{
    public string $html;

    public function __construct(
        FrontRegionRegistry $regions,
        public string $name,
        public ?string $placement = null,
    ) {
        $this->html = $regions->render($name, $placement);
    }

    public function render(): View
    {
        return view('components.front-region');
    }
}
