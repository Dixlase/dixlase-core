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

import '../scss/style.scss';
import './bootstrap';
import './appearance';
// Dry-run release marker — remove after the current dry-run cycle
// completes. See dryrun-marker.js for the sandbox verification recipe.
import './dryrun-marker.js';
import '../../components/auth/js/account-verification';
import '../../components/js/form-color';
import '../../components/js/image-fallback';
import '../../components/js/form-email';
import '../../components/js/form-password-tools';
import '../../components/js/ui-notification';
import '../../components/js/ui-modal';
import '../../components/js/ui-modal-vanilla';
import '../../components/js/csrf-error-handler';
import '../../components/js/ui-tooltip';
import '../../components/js/ui-pagination-controls';
import '../../components/js/ui-admin-bar';
import '../../components/js/ui-appearance-mode-selector';
import '../../components/two-fa/js/passkey-device-name';
import '../../components/two-fa/js/email-challenge';
import '../../components/two-fa/js/passkey-challenge';
import '../../components/two-fa/js/recovery-code-challenge';
import '../../components/two-fa/js/passkey-result';
import '../../components/two-fa/js/recovery-codes';
import '../../components/two-fa/js/passkey-prompt';
import '../../admin/two-fa/js/passkey-prompt-modal';
import '../../components/two-fa/js/two-fa-profile-settings';
import '../../components/two-fa/js/webauthn-utils';
import '../../components/two-fa/js/two-fa-management';
import '../../components/two-fa/js/two-fa-individual-settings';
import '../../components/js/form-content-editor';
import '../../components/js/content-editor-scroll-buttons';
import '../../components/js/content-preview-mixin';
import '../../components/media/js/selector';
import '../../components/media/js/selector-upload';
import '../../components/js/tag-input';
import '../../components/mail-server/js/test';
import '../../components/mail-server/js/verification';
import '../../admin/js/layout';
import '../../admin/settings/security/js/csp';
import '../../admin/settings/security/js/csp-confirmation';
import '../../admin/settings/base/js/maintenance';
import '../../admin/settings/base/js/mode';
import '../../admin/settings/base/js/admin-url';
import '../../admin/settings/security/js/captcha';
import '../../admin/settings/security/js/extensions';
import '../../admin/settings/security/js/integrity-bulk-delete';
import '../../admin/settings/security/js/two-fa';
import '../../admin/settings/systems/js/api';
import '../../admin/settings/systems/js/updates';
import '../../admin/settings/js/zip-upload';
import '../../admin/media/js/settings';
import '../../admin/settings/plugins/js/audit';
import '../../admin/settings/plugins/js/two-stage-modal';
import '../../admin/settings/plugins/js/online-plugins';
import '../../admin/settings/themes/js/audit';
import '../../admin/settings/themes/js/online-themes';
import '../../admin/js/login-flow';
import '../../admin/js/getting-started-card';
import '../../admin/members/js/role-permission-range';
import '../../admin/privacy/js/user-delete';
import Alpine from '@alpinejs/csp';
import collapse from '@alpinejs/collapse'
import { registerCspBridge } from './alpine-csp-bridge';
import { registerSharedAlpineData } from './alpine-data/index.js';

Alpine.plugin(collapse)
registerCspBridge(Alpine);
registerSharedAlpineData(Alpine);
window.Alpine = Alpine;
Alpine.start();