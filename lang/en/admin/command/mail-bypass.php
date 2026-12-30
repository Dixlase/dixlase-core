<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3, as
 *       published by the Free Software Foundation, together with the
 *       Dixlase Plugin and Theme Exception (see
 *       LICENSE-EXCEPTIONS for full exception terms); or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *       (see LICENSE-COMMERCIAL, or contact info@dixlase.org).
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the AGPL terms below.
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

return [
    'invalid_scope' => 'Invalid scope: :scope (use two_fa)',
    'password_reset_not_supported' => 'Resetting a password without an e-mail is not available from the web. Use "php artisan dls:security:reset-password" on the server instead.',
    'reason_prompt' => 'Enter the reason for enabling bypass',
    'reason_required' => 'Reason is required.',
    'warning' => '⚠️ Warning: While the bypass is active, members without a usable recovery code can sign in with the password alone.',
    'confirm_details' => 'Settings: :minutes minutes, scope: :scope, reason: :reason',
    'confirm_enable' => 'Enable mail bypass?',
    'cancelled' => 'Operation cancelled.',
    'enabled' => '✅ Mail bypass enabled (:minutes minutes, until :expires_at)',
    'enable_failed' => 'Failed to enable mail bypass.',
    'security_notice' => '⚠️ Two-factor codes are not sent by e-mail while the bypass is active. Disable it as soon as mail works again.',
    'not_active' => 'Mail bypass is not currently active.',
    'disabled' => '✅ Mail bypass has been disabled.',
    'status_title' => '【Mail Bypass Status】',
    'status_active' => '⚠️ Bypass is ACTIVE',
    'status_inactive' => '✅ Bypass is inactive (normal operation)',
    'field' => 'Field',
    'value' => 'Value',
    'scope' => 'Scope',
    'reason' => 'Reason',
    'expires_at' => 'Expires at',
    'remaining' => 'Remaining',
    'minutes' => 'minutes',
    'enabled_at' => 'Enabled at',
    'affected_features' => 'Affected features:',
    'feature_two_fa' => 'Two-factor authentication (email)',
    'invalid_action' => 'Invalid action: :action',
    'valid_actions' => 'Valid actions:',
    'action_enable' => 'Enable bypass',
    'action_disable' => 'Disable bypass',
    'action_status' => 'Show current status',
];
