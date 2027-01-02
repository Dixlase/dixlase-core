/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * Website: https://exc-d.com
 *
 * @api Stable API available for plugins/themes to import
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

/**
 * Shared Alpine.data() registrations.
 *
 * All registered factories here are written to be valid under the
 * @alpinejs/csp build (the strict-mode bundle): no inline JS expressions,
 * data is exposed as named registrations referenced by `x-data="name"`.
 *
 * Core's common entry (resources/src/common/js/app.js) already calls
 * registerSharedAlpineData(), so every page that loads it has these names:
 * admin, sign-in and install, and a theme's front pages, which load it after
 * the theme's own entry. Only an entry that starts an Alpine of its own,
 * without the common entry, calls it itself:
 *
 *     import Alpine from '@alpinejs/csp';
 *     import { registerSharedAlpineData } from '@/common/js/alpine-data/index.js';
 *
 *     registerSharedAlpineData(Alpine);
 *     Alpine.start();
 *
 * The `@` alias maps to `resources/src` (see vite.config.js). From a file
 * outside that root (or without the alias available), use a relative path.
 *
 * Usage in a Blade view:
 *
 *     <div x-data="accordion" :class="open ? 'open' : ''">
 *         <button type="button" @click="toggle">...</button>
 *         <div x-show="open">...</div>
 *     </div>
 *
 * Most factories accept an init payload via Alpine's built-in mechanism:
 * pass arguments through `x-data="accordion({ open: true })"` — the @alpinejs/csp
 * build allows method calls but not object literals as expression bodies, so
 * for strict-mode code prefer setting initial state via `data-*` attributes
 * read in `init()`.
 */

/**
 * Collapsible / disclosure widget.
 *
 *     <div x-data="accordion">
 *         <button @click="toggle" :aria-expanded="open">Toggle</button>
 *         <div x-show="open">Body</div>
 *     </div>
 *
 * Initial state can be set with `data-open="1"`.
 */
export const accordion = () => ({
    open: false,

    init() {
        if (this.$el?.dataset?.open === '1') {
            this.open = true;
        }
    },

    toggle() {
        this.open = !this.open;
    },

    show() {
        this.open = true;
    },

    hide() {
        this.open = false;
    },
});

/**
 * Generic boolean toggle.
 *
 * Same shape as accordion but the property is named `enabled` to read
 * naturally for switches, on/off settings, etc.
 *
 *     <div x-data="toggle">
 *         <button @click="flip" :class="enabled ? 'on' : 'off'">...</button>
 *     </div>
 */
export const toggle = () => ({
    enabled: false,

    init() {
        const initial = this.$el?.dataset?.enabled;
        if (initial === '1' || initial === 'true') {
            this.enabled = true;
        }
    },

    flip() {
        this.enabled = !this.enabled;
    },

    on() {
        this.enabled = true;
    },

    off() {
        this.enabled = false;
    },
});

/**
 * Tab strip.
 *
 *     <div x-data="tabs">
 *         <button @click="setTab('one')" :class="isActive('one') ? 'active' : ''">One</button>
 *         <button @click="setTab('two')" :class="isActive('two') ? 'active' : ''">Two</button>
 *         <section x-show="isActive('one')">...</section>
 *         <section x-show="isActive('two')">...</section>
 *     </div>
 *
 * Initial active tab via `data-active-tab="one"`.
 */
export const tabs = () => ({
    activeTab: '',

    init() {
        const initial = this.$el?.dataset?.activeTab;
        if (initial) {
            this.activeTab = initial;
        }
    },

    setTab(name) {
        this.activeTab = name;
    },

    isActive(name) {
        return this.activeTab === name;
    },
});

/**
 * Modal / dialog state.
 *
 * Not registered by registerSharedAlpineData(): the name `modal` belongs to
 * the factory behind `<x-ui-modal>` (`x-data="modal()"`, provided through the
 * CSP bridge). Register this one under a name of your own to use it:
 *
 *     Alpine.data('myDialog', modal);
 *
 *     <div x-data="myDialog">
 *         <button @click="open">Open</button>
 *         <div x-show="isOpen" @keydown.escape.window="close">
 *             <button @click="close">×</button>
 *             ...
 *         </div>
 *     </div>
 */
export const modal = () => ({
    isOpen: false,

    init() {
        if (this.$el?.dataset?.open === '1') {
            this.isOpen = true;
        }
    },

    open() {
        this.isOpen = true;
    },

    close() {
        this.isOpen = false;
    },

    toggle() {
        this.isOpen = !this.isOpen;
    },
});

/**
 * Copy text to the clipboard.
 *
 * The Clipboard API exists only in a secure context (HTTPS or localhost),
 * so an admin reached over plain HTTP falls back to selecting the text in
 * a hidden textarea and copying it with execCommand. Resolves to whether
 * the text was copied.
 */
export async function copyText(text) {
    const value = String(text ?? '');
    if (value === '') {
        return false;
    }

    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(value);
            return true;
        }
        return copyWithTextarea(value);
    } catch (err) {
        console.warn('[Dixlase] clipboard copy failed', err);
        return false;
    }
}

function copyWithTextarea(value) {
    const textarea = document.createElement('textarea');
    textarea.value = value;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.top = '-1000px';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    try {
        return document.execCommand('copy');
    } finally {
        textarea.remove();
    }
}

/**
 * Copy-to-clipboard with a transient "copied" indicator.
 *
 *     <div x-data="clipboardCopy">
 *         <span x-ref="source">https://example.com</span>
 *         <button @click="copyFromRef('source')">
 *             <span x-show="!copied">Copy</span>
 *             <span x-show="copied">Copied!</span>
 *         </button>
 *     </div>
 *
 * Or copy a value held in data-copy-text on the clicked element:
 *
 *     <button x-data="clipboardCopy" data-copy-text="https://example.com" @click="copyFromData">
 */
export const clipboardCopy = () => ({
    copied: false,
    timeoutMs: 2000,
    _timer: null,

    init() {
        const t = parseInt(this.$el?.dataset?.timeoutMs || '', 10);
        if (Number.isFinite(t) && t > 0) {
            this.timeoutMs = t;
        }
    },

    destroy() {
        clearTimeout(this._timer);
    },

    async copy(text) {
        if (await copyText(text)) {
            this._flash();
        }
    },

    copyFromRef(refName) {
        const node = this.$refs?.[refName];
        if (!node) {
            return;
        }
        this.copy(node.textContent ?? '');
    },

    copyFromData() {
        this.copy(this.$el?.dataset?.copyText ?? '');
    },

    _flash() {
        this.copied = true;
        clearTimeout(this._timer);
        this._timer = setTimeout(() => {
            this.copied = false;
        }, this.timeoutMs);
    },
});

/**
 * Register the shared data factories with an Alpine instance.
 *
 * The common entry calls this before Alpine.start(), so `accordion`,
 * `toggle`, `tabs` and `clipboardCopy` exist on every page that loads it.
 * `modal` is left out on purpose (see its comment above).
 *
 * Calling it again re-registers the same factories, which is harmless. In
 * Alpine a later Alpine.data() with the same name replaces the earlier one,
 * so do not register a different factory under one of these names.
 */
export function registerSharedAlpineData(Alpine) {
    if (!Alpine || typeof Alpine.data !== 'function') {
        console.error('[Dixlase] registerSharedAlpineData: invalid Alpine instance');
        return;
    }

    Alpine.data('accordion', accordion);
    Alpine.data('toggle', toggle);
    Alpine.data('tabs', tabs);
    Alpine.data('clipboardCopy', clipboardCopy);
}

export default registerSharedAlpineData;
