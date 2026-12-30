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
    'member_not_found' => 'No member matches ":identifier".',
    'actor_required' => 'Name the member the change is recorded under with --as (ID, e-mail address or account name).',
    'actor_inactive' => 'The member ":identifier" is inactive and cannot make changes.',
    'not_allowed' => 'The member :member is not allowed to do this.',
    'invalid_role' => 'Unknown role ":role". Use super_admin, admin, editor, contributor or guest.',
    'role_required' => 'Give the role with --role (super_admin, admin, editor, contributor or guest).',
    'invalid_status' => 'Unknown status ":status". Use active or inactive.',
    'none' => 'No members match.',
    'more' => 'Showing :shown of :total. Use --limit to show more.',
    'col_account' => 'Account',
    'col_email' => 'E-mail',
    'col_role' => 'Role',
    'col_status' => 'Status',
    'col_field' => 'Field',
    'col_value' => 'Value',
    'col_session' => 'Session',
    'col_device' => 'Device',
    'col_last_activity' => 'Last activity',
    'mail_not_ready' => 'The site cannot send mail yet, so no password link can be sent. Test the mail settings first, or leave out --send-password-link.',
    'would_create' => 'Would add :account (:email) as :role.',
    'password_needs_prompt' => 'The password is only read from a hidden prompt. Run the command in a terminal, or use --send-password-link.',
    'password_prompt' => 'Password',
    'password_confirmation_prompt' => 'Password (again)',
    'created' => 'Added member #:id (:account).',
    'link_sent' => 'A link to set the password was sent to :email.',
    'link_failed' => 'The member was added, but the link to set the password could not be sent.',
    'verification_sent' => 'A verification e-mail was sent to :email.',
    'nothing_to_change' => 'Nothing to change. Give at least one of --display-name, --email, --role, --status, --locale, --description.',
    'change' => ':field: :from -> :to',
    'dry_run' => 'Dry run: nothing was changed.',
    'updated' => 'Updated member #:id.',
    'initial_admin' => 'The initial admin cannot be deleted.',
    'not_self' => 'A member cannot delete themselves.',
    'would_delete' => 'Would delete #:id :account (:email).',
    'to_delete' => 'Deleting #:id :account (:email).',
    'confirm_delete' => 'Delete this member?',
    'cancelled' => 'Cancelled.',
    'deleted' => 'Deleted member #:id.',
    'sessions_unavailable' => 'Member sessions are not stored in the database on this site, so they cannot be listed or ended here.',
    'no_sessions' => 'The member has no active sessions.',
    'session_not_found' => 'The member has no active session ":session".',
    'logged_out' => 'Ended :count session(s) of member #:id.',
];
