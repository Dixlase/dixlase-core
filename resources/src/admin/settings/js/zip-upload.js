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
 * ZIP upload form: holds the chosen file's name, and shows it in the
 * progress modal when the form is submitted.
 *
 *     <form x-data="zipUpload('uploadingModal', 'uploadingName')" @submit="showProgress()">
 *         <input type="file" @change="pickFile($event)">
 *         <p x-text="fileName || '...'"></p>
 *     </form>
 */
Alpine.data('zipUpload', (modalId, nameElementId) => ({
    fileName: '',

    pickFile(event) {
        const file = event.target.files[0];
        this.fileName = file ? file.name : '';
    },

    showProgress() {
        const nameElement = document.getElementById(nameElementId);
        if (nameElement) {
            nameElement.textContent = this.fileName;
        }
        if (typeof window.openModal === 'function') {
            window.openModal(modalId);
        }
    },
}));
