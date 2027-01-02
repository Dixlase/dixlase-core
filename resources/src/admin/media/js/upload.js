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
 * Media Upload - Alpine.js component
 * Uploads files automatically as they are selected or dropped, one at a time
 */
import Alpine from '@alpinejs/csp';

Alpine.data('mediaUploader', (uploadUrl, csrfToken, redirectUrl) => ({
    isDragging: false,
    queue: [],
    isUploading: false,
    redirectUrl: redirectUrl,

    /**
     * Texts shown by the script, translated by the server (#1503). They come
     * from the root element's data-messages attribute; the English defaults
     * are only used when the attribute is missing.
     */
    messages: {
        uploaded: ':count file(s) uploaded successfully.',
        failed: 'Upload failed.',
        failedStatus: 'Upload failed (:status).',
        network: 'The upload could not reach the server. Check the connection and try again.',
    },

    init() {
        const raw = this.$el.dataset.messages;
        if (!raw) {
            return;
        }
        try {
            Object.assign(this.messages, JSON.parse(raw));
        } catch (error) {
            // Keep the defaults when the attribute cannot be read.
        }
    },

    get completedCount() {
        return this.queue.filter(item => item.status === 'success' || item.status === 'error').length;
    },

    get successCount() {
        return this.queue.filter(item => item.status === 'success').length;
    },

    get failCount() {
        return this.queue.filter(item => item.status === 'error').length;
    },

    get allDone() {
        return this.queue.length > 0 && this.completedCount === this.queue.length;
    },

    get successMessage() {
        return this.messages.uploaded.replace(':count', String(this.successCount));
    },

    /**
     * Format a file size for display
     */
    formatFileSize(bytes) {
        if (bytes === 0) {
            return '0 B';
        }
        const units = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(1024));
        return (bytes / Math.pow(1024, i)).toFixed(i > 0 ? 1 : 0) + ' ' + units[i];
    },

    /**
     * Handle files chosen in the file picker
     */
    handleFileSelect(event) {
        const files = event.target.files;
        if (files.length > 0) {
            this.addFilesToQueue(files);
        }
    },

    /**
     * Handle files dropped on the drop zone
     */
    handleDrop(event) {
        this.isDragging = false;
        const files = event.dataTransfer.files;
        if (files.length > 0) {
            this.addFilesToQueue(files);
        }
    },

    /**
     * Add files to the queue and start uploading them
     */
    addFilesToQueue(files) {
        for (const file of files) {
            this.queue.push({
                file: file,
                name: file.name,
                sizeLabel: this.formatFileSize(file.size),
                status: 'pending',
                error: null,
                warnings: [],
            });
        }
        this.processQueue();
    },

    /**
     * Upload the queued files one after another
     */
    async processQueue() {
        if (this.isUploading) {
            return;
        }
        this.isUploading = true;

        for (const item of this.queue) {
            if (item.status !== 'pending') {
                continue;
            }

            item.status = 'uploading';

            try {
                const formData = new FormData();
                formData.append('files[]', item.file);

                const response = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });

                if (!response.ok) {
                    const data = await response.json().catch(() => null);
                    item.status = 'error';
                    item.error = this.errorFrom(data, response.status);
                    continue;
                }

                const data = await response.json();
                item.warnings = this.warningsFrom(data, item.name);
                if (data.success) {
                    item.status = 'success';
                } else if (data.results && data.results.length > 0) {
                    const result = data.results[0];
                    if (result.success) {
                        item.status = 'success';
                    } else {
                        item.status = 'error';
                        item.error = result.error || this.messages.failed;
                    }
                } else {
                    item.status = 'error';
                    item.error = this.errorFrom(data, response.status);
                }
            } catch (error) {
                item.status = 'error';
                item.error = this.messages.network;
            }
        }

        this.isUploading = false;
    },

    /**
     * The warnings the server gave for one uploaded file (#1504), such as an
     * SVG that was sanitised or a ZIP with hidden files. Each file is sent on
     * its own, so the response's warnings all belong to it. The server's
     * texts are already translated; the leading "name: " is dropped because
     * the list shows them under the file's name.
     *
     * @param {object|null} data - The parsed response body
     * @param {string} name - The file's name
     * @returns {string[]}
     */
    warningsFrom(data, name) {
        const result = data && Array.isArray(data.results) ? data.results[0] : null;
        const list = result && Array.isArray(result.warnings)
            ? result.warnings
            : (data && Array.isArray(data.warnings) ? data.warnings : []);
        const prefix = name + ': ';

        return list.map((warning) => {
            const text = String(warning);
            return text.startsWith(prefix) ? text.slice(prefix.length) : text;
        });
    },

    /**
     * The server's own reason for a refused upload, as text (#1180).
     *
     * Admin JSON errors come in an envelope,
     * {"error": {"code", "message", "details": {field: [messages]}}}, so
     * error is an object there and was shown as "[object Object]". The
     * older shapes ({"errors": {...}} and a plain {"error": "..."}) are
     * still read.
     *
     * @param {object|null} data - The parsed response body, if any
     * @param {number} status - The HTTP status
     * @returns {string}
     */
    errorFrom(data, status) {
        const envelope = data && typeof data.error === 'object' ? data.error : null;
        const details = (envelope && envelope.details) || (data && data.errors);
        const validation = details ? Object.values(details).flat()[0] : '';
        const plain = data && typeof data.error === 'string' ? data.error : '';
        const message = validation || plain || (envelope && envelope.message) || (data && data.message) || '';

        return message ? String(message) : this.messages.failedStatus.replace(':status', String(status));
    },
}));
