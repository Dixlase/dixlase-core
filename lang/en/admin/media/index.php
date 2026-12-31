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
    'heading' => 'Media Master',
    'description' => 'Manage uploaded media files including images, videos, and documents.',
    'upload_new_file' => 'Upload New File',
    'no_files' => 'No files found',
    'upload_first_file' => 'Upload your first file',
    'preview' => 'Preview',
    'download' => 'Download',
    'delete' => 'Delete',
    'delete_message' => 'Are you sure you want to delete "{fileName}"?<br>This action cannot be undone.',

    'success' => [
        'uploaded' => 'File uploaded successfully.',
        'uploaded_count' => ':count file(s) uploaded successfully.',
        'deleted' => 'File deleted successfully.',
        'deleted_count' => ':count file(s) deleted.',
        'updated' => 'Media information updated successfully.',
    ],

    'error' => [
        'save_failed' => 'Failed to save file.',
        'file_not_exists' => 'File does not exist.',
        'bulk_delete_partial' => ':count file(s) could not be deleted.',
        'delete_not_allowed' => 'You do not have permission to delete files.',
    ],

    'bulk' => [
        'enter_select' => 'Select',
        'exit_select' => 'Done',
        'select_all' => 'Select all on this page',
        'clear' => 'Clear',
        'selected_count' => ':count selected',
        'delete_selected' => 'Delete selected',
        'confirm_title' => 'Delete selected files',
        'confirm_message' => 'Delete <strong>:count</strong> selected file(s)?<br>This action cannot be undone.',
    ],

    'types' => [
        'image' => 'Image',
        'video' => 'Video',
        'audio' => 'Audio',
        'document' => 'Document',
    ],

    'search' => [
        'file_name_placeholder' => 'Search by file name, alt text, caption, description or tag',
        'date_from' => 'Upload Date (From)',
        'date_to' => 'Upload Date (To)',
    ],
];
