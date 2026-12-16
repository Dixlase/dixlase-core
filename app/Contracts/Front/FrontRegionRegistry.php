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

namespace App\Contracts\Front;

/**
 * Lets extensions put views into named regions of the active theme's front layout.
 *
 * A theme renders a region by name with `<x-front-region>`; every view registered
 * against that name is rendered there, in priority order. The theme does not name
 * the extensions that contribute, and an extension does not name the theme, so
 * neither has to reach into the other's views — and several extensions can answer
 * the same region.
 *
 * Register from your ServiceProvider's boot(). boot() runs only for an enabled
 * extension, so a disabled one contributes nothing:
 *
 * ```php
 * $this->app->make(FrontRegionRegistry::class)
 *     ->add(FrontRegionRegistry::HEADER_ACTIONS, 'my-plugin::front.header-actions');
 * ```
 *
 * A contributed view receives `$region` (the region name), `$placement` (what the
 * theme passed, or null) and any data given to add(). One that throws is skipped and
 * logged; the rest of the region and the page still render.
 */
interface FrontRegionRegistry
{
    /**
     * The controls at the end of the front header: sign-in and sign-out, an account
     * menu, and similar. A theme renders it in its desktop bar and in its mobile menu,
     * telling them apart with `placement` (`desktop` / `mobile`).
     */
    public const HEADER_ACTIONS = 'header.actions';

    /**
     * Lowest priority first. Contributions with the same priority keep the order they
     * were added in.
     */
    public const DEFAULT_PRIORITY = 100;

    /**
     * Register a view for a region.
     *
     * @param  string  $region  lowercase words joined by `.` or `-` (`header.actions`)
     * @param  string  $view  the view name, usually in the extension's own namespace
     * @param  array<string, mixed>  $data  passed to the view on every render
     *
     * @throws \InvalidArgumentException when the region name is malformed
     */
    public function add(string $region, string $view, int $priority = self::DEFAULT_PRIORITY, array $data = []): void;

    /**
     * Whether anything is registered for the region.
     */
    public function has(string $region): bool;

    /**
     * Render every contribution to the region, in priority order, and return the
     * concatenated HTML. Returns an empty string when nothing is registered or every
     * contribution failed.
     *
     * @param  array<string, mixed>  $data  passed to every contribution, on top of its own
     */
    public function render(string $region, ?string $placement = null, array $data = []): string;
}
