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
 * Media settings form: tracks which risky file types are allowed so the
 * warning list can follow the checkboxes, and whether the ZIP settings are open.
 */

import Alpine from 'alpinejs';

const RISKY_TYPES = ['svg', 'zip', 'pdf', 'docx', 'tex'];

Alpine.data('mediaSettings', (zipEnabled = true, allowed = '') => {
    const allowedList = String(allowed).split(',');
    const riskyTypes = {};
    RISKY_TYPES.forEach((ext) => {
        riskyTypes[ext] = allowedList.includes(ext);
    });

    return {
        showZipSettings: Boolean(zipEnabled),
        riskyTypes,

        get hasRiskyTypes() {
            return RISKY_TYPES.some((ext) => this.riskyTypes[ext]);
        },

        updateRiskyType(ext, checked) {
            if (Object.prototype.hasOwnProperty.call(this.riskyTypes, ext)) {
                this.riskyTypes[ext] = checked;
            }
        },
    };
});
