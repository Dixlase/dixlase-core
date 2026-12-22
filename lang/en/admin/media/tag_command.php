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
    'member_required' => 'Name the member to record the change under with --as (a member ID or e-mail address).',
    'member_not_found' => 'No member matches ":identifier".',
    'member_inactive' => 'The member ":identifier" is not active.',
    'not_allowed' => 'The member :member may not edit media.',
    'tag_not_found' => 'No tag is named “:tag”.',
    'name_too_long' => 'A tag name can be at most :max characters.',
    'media_not_found' => 'No file in the media library matches ":media". Give its ID or its path (/storage/media/<file>).',
    'no_media' => 'Name at least one file.',
    'no_tags' => 'There are no tags yet.',
    'column_id' => 'ID',
    'column_name' => 'Tag',
    'column_count' => 'Files',
    'created' => 'Created the tag “:tag”.',
    'renamed' => 'Renamed the tag “:from” to “:to”.',
    'would_delete' => 'Would delete the tag “:tag” and take it off :count file(s). The files stay.',
    'confirm_delete' => 'Delete the tag “:tag”? It is taken off :count file(s); the files stay.',
    'cancelled' => 'Nothing was changed.',
    'deleted' => 'Deleted the tag “:tag” and took it off :count file(s).',
    'would_create' => 'Would create the tag “:tag”.',
    'would_attach' => 'Would add “:tag” to #:id :name',
    'would_detach' => 'Would remove “:tag” from #:id :name',
    'attach_summary_dry' => '“:tag” would be added to :changed file(s); :unchanged already have it.',
    'attach_summary' => 'Added “:tag” to :changed file(s); :unchanged already had it.',
    'detach_summary_dry' => '“:tag” would be removed from :changed file(s); :unchanged do not have it.',
    'detach_summary' => 'Removed “:tag” from :changed file(s); :unchanged did not have it.',
];
