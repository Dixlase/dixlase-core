<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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

return [
    'session_management' => 'Session Management',
    'session_management_description' => 'Configure session encryption and lifetime settings.',
    'session_encrypt' => 'Session Encryption',
    'session_encrypt_help' => 'Encrypt session data for enhanced security. This may slightly impact performance.',
    'session_lifetime' => 'Default Session Lifetime',
    'session_lifetime_help' => 'Set how long users remain logged in. Users will be automatically logged out after this period.',
    'recent_auth' => 'Re-authentication',
    'recent_auth_description' => 'Before an operation that changes how the site or its members are protected, the admin panel asks the member to confirm their password or a passkey.',
    'recent_auth_minutes' => 'How long a confirmation lasts',
    'recent_auth_minutes_help' => 'After confirming, the member is not asked again for this many minutes, counted from the confirmation. Choose between :min and :max minutes; re-authentication cannot be turned off.',
    'settings_updated' => 'Session settings have been updated.',
];
