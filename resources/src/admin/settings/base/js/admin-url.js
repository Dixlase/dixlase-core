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
 *
 * Admin URL field of Settings > Base > Admin
 * (resources/views/admin/settings/base/admin.blade.php): previews the full
 * admin URL from the prefix and suffix, and copies it.
 *
 * Written for the @alpinejs/csp build: the initial values arrive through
 * data-* attributes, and the view only calls methods and reads properties.
 */

import Alpine from 'alpinejs';

Alpine.data('adminUrlSettings', () => ({
    prefix: '',
    suffix: '',
    baseUrl: '',
    copied: false,

    init() {
        this.prefix = this.$el.dataset.prefix || '';
        this.suffix = this.$el.dataset.suffix || '';
        this.baseUrl = this.$el.dataset.baseUrl || '';
    },

    fullUrl() {
        return this.baseUrl + '/' + this.prefix + '-' + this.suffix;
    },

    copyIconClass() {
        return this.copied ? 'fa-check-circle text-green-500 dark:text-green-400' : 'fa-copy';
    },

    copyUrl() {
        navigator.clipboard.writeText(this.fullUrl());
        this.copied = true;
        setTimeout(() => {
            this.copied = false;
        }, 2000);
    },
}));
