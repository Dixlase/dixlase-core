/*
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

/**
 * Observers of the admin layout, registered as Alpine components (#1196).
 *
 * They used to be written inline in x-init, which the strict
 * (@alpinejs/csp) build cannot evaluate: the banner height was never
 * measured, so the banners could cover the header, and the main area got
 * no transition.
 */
import Alpine from 'alpinejs';

/**
 * Keeps --admin-banner-offset equal to the height of the banner stack,
 * so the admin bar and the page sit below whatever banners are shown.
 *
 *     <div id="admin-banner-stack" x-data="adminBannerStack">
 */
Alpine.data('adminBannerStack', () => ({
    init() {
        const update = () => {
            const height = this.$el.offsetHeight || 0;
            document.documentElement.style.setProperty('--admin-banner-offset', height + 'px');
        };

        update();
        new ResizeObserver(update).observe(this.$el);
        window.addEventListener('resize', update);
    },
}));

/**
 * Adds the transition of the main area once the page has been drawn, so
 * the first paint does not animate.
 *
 * On the appearance page (data-transition-enabled="1") everything
 * transitions, to follow the appearance switch; elsewhere only the margins
 * do, to follow the sidebars opening and closing.
 *
 *     <main x-data="adminMainContent" data-transition-enabled="1">
 */
Alpine.data('adminMainContent', () => ({
    init() {
        const el = this.$el;
        const isAppearancePage = el.dataset.transitionEnabled === '1';
        const easing = 'cubic-bezier(0.4, 0, 0.2, 1)';

        setTimeout(() => {
            el.classList.remove('transition-colors');

            if (isAppearancePage) {
                el.classList.add('transition-all', 'duration-300');
                el.style.transitionProperty = 'all';
            } else {
                el.style.transitionProperty = 'margin-left, margin-right';
            }

            el.style.transitionDuration = '300ms';
            el.style.transitionTimingFunction = easing;
        }, 100);

        // transition-colors added back by an appearance switch would
        // override transition-all, so it is removed again at once
        new MutationObserver(() => {
            if (el.classList.contains('transition-colors') && el.classList.contains('transition-all')) {
                el.classList.remove('transition-colors');
            }
        }).observe(el, { attributes: true, attributeFilter: ['class'] });
    },
}));
