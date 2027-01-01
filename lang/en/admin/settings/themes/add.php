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
    'heading' => 'Add Theme',
    'description' => 'Upload a ZIP file to install a new theme.',
    'upload_title' => 'Upload Theme',
    'file_select_label' => 'Select File',
    'drag_drop_text' => 'Drag file here or click to upload',
    'supported_format' => 'Supported format:',
    'upload_limit' => 'Maximum upload file size:',
    'upload_button' => 'Upload and Add',
    'uploading_title' => 'Uploading Theme',
    'uploading_wait' => 'Please wait while the file is being uploaded and extracted.',
    'name' => 'Theme Name',

    // Tabs
    'tab_zip' => 'From ZIP File',
    'tab_online' => 'From Online',

    // Online install
    'online' => [
        'title' => 'Install from Online',
        'description' => 'Browse and download themes from the configured extension source.',
        'loading' => 'Loading available themes...',
        'no_themes' => 'No themes available from this source.',
        'connection_error' => 'Failed to connect to the extension source.',
        'download' => 'Download',
        'download_confirm_title' => 'Download Theme',
        'download_confirm_message' => 'Do you want to download theme ":name"?',
        'development_branch_badge' => 'dev branch',
        'development_branch_hint' => 'This extension publishes no release and no version tag. Downloading it takes the current state of its development branch, which changes without notice.',
        'downloading' => 'Downloading...',
        'downloading_title' => 'Downloading Theme',
        'downloading_wait' => 'Please wait until the download completes.',
    ],

    // Controller Messages
    'messages' => [
        'download_success' => 'Theme ":name" downloaded successfully. Please install from the list.',
        'download_failed' => 'Theme download failed: :error',
        'zip_extract_failed' => 'Failed to extract ZIP file.',
        'archive_too_large' => 'The ZIP file would expand to more than :max MB, which is more than an extension is allowed to be.',
        'archive_too_many_entries' => 'The ZIP file holds :count entries; an extension may hold at most :max.',
        'archive_ratio_too_high' => 'The ZIP file is compressed :ratio times over, more than the :max an extension is allowed. It was not extracted.',
        'no_valid_directory' => 'No valid theme directory found in the ZIP file.',
        'directory_exists' => "Theme directory ':directory' already exists.",
        'theme_json_not_found' => 'theme.json not found.',
    ],
];
