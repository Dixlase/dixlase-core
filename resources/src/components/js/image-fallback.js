/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * Website: https://exc-d.com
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

import Alpine from 'alpinejs';

/**
 * Swap in a default image when the real one fails to load.
 *
 *     <img src="..." x-data="imageFallback('/default.svg')" x-on:error="useFallback()">
 *
 * The swap happens once, so a default image that is missing as well does
 * not raise the error event again and again.
 */
Alpine.data('imageFallback', (url = '') => ({
    usedFallback: false,

    useFallback() {
        if (this.usedFallback || !url) {
            return;
        }
        this.usedFallback = true;
        this.$el.src = url;
    },
}));
