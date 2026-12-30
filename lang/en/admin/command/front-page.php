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
    'actor_required' => 'Name the member doing this with --as (ID, e-mail address or account name).',
    'actor_not_found' => 'No active member matches ":identifier".',
    'not_allowed' => ':member may not change the front page.',
    'unreadable' => 'Cannot read ":path".',
    'none' => 'There is no front page yet. Create one with dls:front:create.',
    'exists' => 'The front page already exists. Change it with dls:front:update.',
    'content_required' => 'Give the new body with --content-file (a path, or - for standard input).',
    'pending_file_changes' => 'The front page\'s files hold changes made outside the admin panel. Publish or discard them first (dls:content:publish-files).',
    'created' => 'Created the front page (:lang).',
    'updated' => 'Updated the front page.',
];
