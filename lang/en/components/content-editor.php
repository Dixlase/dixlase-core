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
    'tab_content' => 'Content',
    'tab_css' => 'CSS',
    'tab_js' => 'JavaScript',
    'insert_image' => 'Insert image',
    'insert_image_help' => 'Choose an image from the media library and insert it at the cursor',
    'insert_embed' => 'Insert embed',
    'insert_embed_help' => 'Embed a YouTube video, an X post or a GitHub repository at the cursor',
    'insert_link' => 'Insert link',
    'insert_link_help' => 'Link the selected text or image, or insert a link at the cursor (Cmd/Ctrl+K)',
    'link' => [
        'title' => 'Insert link',
        'url' => 'URL',
        'url_help' => 'A web address (https://), mailto:, tel:, a path on this site starting with / or an anchor starting with #.',
        'url_invalid' => 'Enter an https:// address, mailto:, tel:, a path starting with / or an anchor starting with #',
        'text' => 'Text',
        'text_help' => 'Left empty, the URL is shown as the text.',
        'image_selected' => 'The selected image becomes the link.',
        'new_window' => 'Open in a new window',
        'insert' => 'Insert',
    ],
    'embed' => [
        'title' => 'Insert embed',
        'service' => 'Service',
        'url' => 'URL',
        'url_help' => 'Paste the address of the video, post or repository. A URL the service does not recognise is shown as a plain link.',
        'url_invalid' => 'Enter a URL that starts with https://',
        'insert' => 'Insert',
        'youtube_title' => 'YouTube video',
        'x_title' => 'Post by :user',
    ],

    'editor_type_locked_help' => 'Editor type is locked after creation. To change it, reset and recreate the content.',

    'storage_section' => 'Storage',
    'storage_type_label' => 'Storage Type',
    'storage_file_path' => 'File path:',
    'storage_file_warning' => 'With file storage you can edit the file directly in a local editor or manage it with Git. A change made outside the admin panel waits on the edit screen until it is applied or discarded, and applying it records a revision. Until then the site keeps showing the previous content, except under “Show on file save”, which takes effect only in a local environment.',
    'storage_type_locked_help' => 'Storage type is locked after creation. To change it, reset and recreate the content.',

    'preview_tab_edit' => 'Edit',
    'preview_tab_preview' => 'Preview',
    'preview_loading' => 'Loading preview...',
    'preview_error' => 'Failed to load preview.',
    'preview_empty' => 'Enter content to preview.',

    // 共通プレビューペイン
    'preview_title' => 'Preview',
    'preview_show' => 'Show preview',
    'preview_hide' => 'Hide preview',
    'device_mobile' => 'Mobile',
    'device_tablet' => 'Tablet',
    'device_desktop' => 'Desktop',
    'device_free' => 'Free size',
    'preview_width' => 'Width',
    'preview_height' => 'Height',
    'scroll_to_editor' => 'Scroll to editor',
    'scroll_to_preview' => 'Scroll to preview',

    // 別タブプレビュー
    'new_tab_preview' => 'Preview',
    'new_tab_preview_help' => 'Preview the current content in its own tab before saving. Previewing again updates the same tab.',

    // Public URL under the preview button
    'public_url_label' => 'Public URL',
    'planned_url_label' => 'URL when published',
    'public_url_open' => 'Open in a new tab',
    'public_url_copy' => 'Copy the URL',
    'public_url_copied' => 'Copied',
    'public_url_from_title' => 'With no slug, one is made from the title when you save.',
    'public_url_changes_on_save' => 'Saving changes the URL.',

    // Publish settings section
    'publish_section' => 'Publish settings',
    'publish_status' => 'Status',
    'publish_published_at' => 'Publish at',
    'publish_published_at_help' => 'When it goes on the site. A scheduled item needs one.',
    'publish_end_at' => 'End at',
    'publish_summary_scheduled' => 'Scheduled: :date',

    // Source language field
    'source_language_label' => 'Language',
    'source_language_help' => 'The language this is written in. Other languages are added as translations after saving.',
    'source_language_change_help' => 'The language this is written in. Changing it keeps the text; a translation in the chosen language moves to the current one.',
    'source_language_confirm' => 'Change it anyway: :old will have no text of its own and will show this text',
    'source_language_unconfirmed' => 'There is no translation in the chosen language, so :old would be left with no text of its own. Confirm the change to save it.',
];
