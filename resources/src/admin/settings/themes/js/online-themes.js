/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * Website: https://exc-d.com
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
 *
 * オンラインテーマ一覧 Alpine.js コンポーネント
 */

import Alpine from '@alpinejs/csp';

Alpine.data('onlineThemes', (config) => ({
    themes: [],
    status: 'idle',
    errorMessage: '',
    downloadingSlug: null,
    downloadingName: '',
    pendingTheme: null,

    init() {
        this.fetchThemes();

        // The confirmation modal's Download button sits outside this
        // component, in the modals stack, so its handler is attached here.
        const confirmButton = document.getElementById('confirmDownloadThemeBtn');
        if (confirmButton) {
            confirmButton.addEventListener('click', () => this.confirmDownload());
        }

        // The download asks for a fresh confirmation first (#1126); when the
        // member cancels it, nothing was sent, so the progress modal goes.
        window.addEventListener('dixlase:recent-auth-cancelled', () => {
            if (this.downloadingSlug === null) return;
            this.downloadingSlug = null;
            if (typeof window.closeModal === 'function') {
                window.closeModal('downloadingThemeModal');
            }
        });
    },

    async fetchThemes() {
        this.status = 'loading';
        this.errorMessage = '';

        try {
            const response = await fetch(config.listUrl, {
                headers: { 'Accept': 'application/json' },
            });

            const data = await response.json();

            if (data.success) {
                this.themes = data.themes || [];
                this.status = this.themes.length > 0 ? 'loaded' : 'empty';
            } else {
                this.status = 'error';
                this.errorMessage = data.message || '';
            }
        } catch (error) {
            this.status = 'error';
            this.errorMessage = error.message;
        }
    },

    download(theme) {
        if (this.downloadingSlug) return;

        // API が想定外の型を返した場合に備え、slug を文字列化して防御する。
        // 非文字列・空文字の場合は送信しない（サーバ側は空以外を受け付ける）。
        const slug = typeof theme.slug === 'string' ? theme.slug.trim() : '';
        if (! slug) {
            console.warn('[onlineThemes] theme.slug is not a usable string:', theme.slug);
            return;
        }

        // Ask before downloading, as the plugin screen does.
        this.pendingTheme = theme;
        const name = typeof theme.name === 'string' ? theme.name : slug;
        const messageEl = document.getElementById('confirmDownloadThemeMessage');
        if (messageEl) {
            const template = messageEl.dataset.template || '';
            messageEl.textContent = template.replace('__NAME__', name);
        }
        if (typeof window.openModal === 'function') {
            window.openModal('confirmDownloadThemeModal');
        }
    },

    confirmDownload() {
        const theme = this.pendingTheme;
        if (! theme || this.downloadingSlug) return;

        const slug = typeof theme.slug === 'string' ? theme.slug.trim() : '';
        if (! slug) return;

        this.pendingTheme = null;
        this.downloadingSlug = slug;
        this.downloadingName = typeof theme.name === 'string' ? theme.name : slug;

        if (typeof window.closeModal === 'function') {
            window.closeModal('confirmDownloadThemeModal');
        }

        // 共通モーダルコンポーネントを開く（Alpine スコープ越えを避けるため DOM に直接書き込む）
        const nameEl = document.getElementById('downloadingThemeName');
        if (nameEl) {
            nameEl.textContent = this.downloadingName;
        }
        if (typeof window.openModal === 'function') {
            window.openModal('downloadingThemeModal');
        }

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = config.downloadUrl;

        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = config.csrfToken;
        form.appendChild(csrfInput);

        const slugInput = document.createElement('input');
        slugInput.type = 'hidden';
        slugInput.name = 'slug';
        slugInput.value = slug;
        form.appendChild(slugInput);

        document.body.appendChild(form);

        // 2 回 RAF を挟んでモーダルの開く遷移を描画してからフォーム送信する
        requestAnimationFrame(() => {
            requestAnimationFrame(() => form.submit());
        });
    },
}));
