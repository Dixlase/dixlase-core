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

namespace App\Contracts\Plugin;

/**
 * Deprecated: use ApiResourceProviderInterface to declare content types
 *
 * Nothing in core reads this interface. The content types on a site are
 * listed by GET /api/v1/resources, built from ApiResourceProviderInterface,
 * which carries a label, a source and filters as well as the type. Kept so
 * existing implementations still load; it will be removed in a later minor.
 *
 * @deprecated Implement ApiResourceProviderInterface instead.
 */
interface ContentProviderCapableInterface extends PluginCapabilityInterface
{
    /**
     * Get the types of content to provide
     *
     * @return array<string> Example: ['page', 'post']
     */
    public function getContentTypes(): array;

    /**
     * Check if the specified content type is provided
     */
    public function providesContentType(string $type): bool;
}
