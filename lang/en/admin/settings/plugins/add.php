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
    'heading' => 'Add Plugin',
    'description' => 'Upload a ZIP file to install a new plugin.',
    'upload_title' => 'Plugin Upload',
    'file_select_label' => 'Select ZIP File:',
    'drag_drop_text' => 'Drag file here or click to upload',
    'supported_format' => 'Supported format:',
    'upload_limit' => 'Maximum upload file size:',
    'upload_button' => 'Upload and Add',
    'uploading_title' => 'Uploading Plugin',
    'uploading_wait' => 'Please wait while the file is being uploaded and extracted.',
    'enable_plugin_text' => 'To enable the plugin,',
    'enable_from_here' => 'click here',
    'enable_instruction' => 'to enable.',
    'name' => 'Plugin Name',

    // Tabs
    'tab_zip' => 'From ZIP File',
    'tab_online' => 'From Online',

    // Online install
    'online' => [
        'title' => 'Install from Online',
        'description' => 'Browse and download plugins from the configured extension source.',
        'loading' => 'Loading available plugins...',
        'no_plugins' => 'No plugins available from this source.',
        'connection_error' => 'Failed to connect to the extension source.',
        'source_not_configured' => 'Extension source is not configured.',
        'configure_link' => 'Configure in Security Settings',
        'download' => 'Download',
        'development_branch_badge' => 'dev branch',
        'development_branch_hint' => 'This extension publishes no release and no version tag. Downloading it takes the current state of its development branch, which changes without notice.',
        'download_confirm_title' => 'Download Plugin',
        'download_confirm_message' => 'Do you want to download plugin ":name"?',
        'downloading' => 'Downloading...',
        'downloading_title' => 'Downloading Plugin',
        'downloading_wait' => 'Please wait until the download completes.',
        'version' => 'v:version',
        'by_author' => 'by :author',
    ],

    // Controller Messages
    'messages' => [
        'upload_success' => 'Plugin upload completed. Please install from the list.',
        'upload_failed' => 'Plugin upload failed: :error',
        'zip_extract_failed' => 'Failed to extract ZIP file.',
        'archive_too_large' => 'The ZIP file would expand to more than :max MB, which is more than an extension is allowed to be.',
        'archive_too_many_entries' => 'The ZIP file holds :count entries; an extension may hold at most :max.',
        'archive_ratio_too_high' => 'The ZIP file is compressed :ratio times over, more than the :max an extension is allowed. It was not extracted.',
        'no_valid_directory' => 'No valid plugin directory found in the ZIP file.',
        'directory_exists' => "Plugin directory ':directory' already exists.",
        'composer_not_found' => 'composer.json not found.',
        'slug_conflict' => "This plugin declares the slug ':slug', which is already used by ':directory'. It was not added.",
        'download_success' => 'Plugin ":name" downloaded successfully. Please install from the list.',
        'download_failed' => 'Plugin download failed: :error',
    ],
];
