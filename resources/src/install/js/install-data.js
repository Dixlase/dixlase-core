/*
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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
 * Alpine components for the install screens, registered by name so the
 * strict (CSP) Alpine build can run them (#1352).
 */

import Alpine from '@alpinejs/csp';

const COPIED_RESET_MS = 2000;

/**
 * Copy button: copies the text of the element with the given id and shows
 * a check mark for a moment.
 */
Alpine.data('installCopy', (sourceId = '') => ({
    copied: false,

    copy() {
        const source = document.getElementById(sourceId);
        if (!source || !navigator.clipboard) {
            return;
        }
        navigator.clipboard.writeText(source.textContent.trim());
        this.copied = true;
        setTimeout(() => {
            this.copied = false;
        }, COPIED_RESET_MS);
    },
}));

/**
 * Admin URL preview: in detailed mode the prefix and suffix are editable;
 * in simple mode only the base is passed and the URL is fixed.
 */
Alpine.data('installAdminUrl', (baseUrl = '', prefix = '', suffix = '', fixedUrl = '') => ({
    baseUrl,
    prefix,
    suffix,
    fixedUrl,
    copied: false,

    fullUrl() {
        if (this.fixedUrl !== '') {
            return this.fixedUrl;
        }
        return this.baseUrl + '/' + this.prefix + '-' + this.suffix;
    },

    pickPrefix(event) {
        this.prefix = event.target.value;
    },

    copyIconClass() {
        return this.copied ? 'fa-check-circle text-green-500 dark:text-green-400' : 'fa-copy';
    },

    copyUrl() {
        if (!navigator.clipboard) {
            return;
        }
        navigator.clipboard.writeText(this.fullUrl());
        this.copied = true;
        setTimeout(() => {
            this.copied = false;
        }, COPIED_RESET_MS);
    },
}));

/**
 * Confirm screen: marks the form as installing and opens the progress modal.
 */
Alpine.data('installConfirm', (modalId = 'installProgressModal') => ({
    installing: false,

    start() {
        this.installing = true;
        this.$nextTick(() => {
            if (typeof window.openModal === 'function') {
                window.openModal(modalId);
            }
        });
    },

    backLinkClass() {
        return this.installing ? 'pointer-events-none opacity-50' : '';
    },
}));

/**
 * Database screen: swaps the default database value when the driver changes
 * and runs the connection test.
 */
Alpine.data('installDatabase', (driver = 'mysql', sqliteDefaultPath = '', pendingMessage = '') => ({
    driver,
    sqliteDefaultPath,
    mysqlDefaultDb: 'dixlase',
    connectionSuccess: false,
    testResult: pendingMessage,
    testResultClass: 'text-red-600 dark:text-red-400',

    init() {
        this.$watch('driver', () => this.onDriverChange());
        this.onDriverChange();
    },

    isSqlite() {
        return this.driver === 'sqlite';
    },

    onDriverChange() {
        // Swap db_database default when the driver toggles, so the user
        // sees a sensible starting value for each backend (a name for
        // MySQL, an absolute path for SQLite).
        const dbInput = document.getElementById('db_database');
        if (!dbInput) {
            return;
        }
        if (this.driver === 'sqlite' && (dbInput.value === '' || dbInput.value === this.mysqlDefaultDb)) {
            dbInput.value = this.sqliteDefaultPath;
        } else if (this.driver !== 'sqlite' && dbInput.value === this.sqliteDefaultPath) {
            dbInput.value = this.mysqlDefaultDb;
        }
    },

    async testDatabaseConnection() {
        const formData = new FormData();
        formData.append('db_connection', document.getElementById('db_connection').value);
        formData.append('db_database', document.getElementById('db_database').value);
        if (this.driver !== 'sqlite') {
            formData.append('db_host', document.getElementById('db_host').value);
            formData.append('db_port', document.getElementById('db_port').value);
            formData.append('db_username', document.getElementById('db_username').value);
            formData.append('db_password', document.getElementById('db_password').value);
        }
        formData.append('_token', document.querySelector('input[name=_token]').value);

        try {
            const response = await fetch(document.getElementById('db-test-url').value, {
                method: 'POST',
                body: formData,
            });
            const data = await response.json();

            if (data.success) {
                this.testResult = document.getElementById('db-success-message').value;
                this.testResultClass = 'text-green-600 dark:text-green-400';
                this.connectionSuccess = true;
            } else {
                this.testResult = data.message || 'Connection failed';
                this.testResultClass = 'text-red-600 dark:text-red-400';
                this.connectionSuccess = false;
            }
        } catch (error) {
            this.testResult = 'Connection test failed';
            this.testResultClass = 'text-red-600 dark:text-red-400';
            this.connectionSuccess = false;
        }
    },
}));
