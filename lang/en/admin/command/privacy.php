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
    'actor_required' => 'Name the super admin doing this with --as (ID, e-mail address or account name).',
    'actor_not_found' => 'No active member matches ":identifier".',
    'super_admin_only' => 'Only a super admin may export or erase personal data.',
    'invalid_scope' => 'Unknown scope ":scope". Use site or network.',
    'invalid_mode' => 'Give --mode as anonymize, soft_delete or hard_delete (got ":mode").',
    'member_not_found' => 'No member matches ":identifier".',
    'invalid_output' => 'Cannot write the ZIP to ":path".',
    'exported' => 'Exported the personal data of member #:id to :path.',
    'about_to_erase' => 'About to erase the personal data of member #:id (:email): mode :mode, scope :scope. This cannot be undone.',
    'confirm_erase' => 'Erase it?',
    'cancelled' => 'Cancelled. Nothing was erased.',
    'not_recorded' => 'The erasure could not be recorded in the audit log, so nothing was erased.',
    'col_provider' => 'Provider',
    'col_deleted' => 'Deleted',
    'col_anonymized' => 'Anonymized',
    'col_errors' => 'Errors',
    'erased' => 'Erased the personal data of member #:id.',
    'erased_with_errors' => 'Some providers reported errors. Check them above.',
];
