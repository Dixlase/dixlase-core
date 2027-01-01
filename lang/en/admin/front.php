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
    'heading' => 'Front Page Management',
    'description' => 'Manage front page content.',

    'index' => [
        'heading' => 'Front Page Master',
        'description' => 'Manage front page content. Create, edit, or reset the front page.',

        'content_exists_title' => 'Front Page Content',
        'language' => 'Language',
        'editor_type' => 'Editor Type',
        'storage_type' => 'Storage Type',
        'last_updated' => 'Last Updated',

        'edit_button' => 'Edit Content',
        'reset_button' => 'Reset',

        'no_content_title' => 'No Content Yet',
        'no_content_description' => 'Front page content has not been created yet. Click the button below to create it.',
        'create_button' => 'Create Front Page',

        'reset_success' => 'Front page content has been reset.',
    ],

    'create' => [
        'script_authoring_denied' => 'The HTML editor is available to administrators. Choose Markdown, or ask an administrator.',
        'heading' => 'Create Front Page',
        'description' => 'Set up the front page content with your preferred language and editor type.',

        'lang_label' => 'Language',
        'editor_type_label' => 'Editor Type',
        'editor_type_help' => 'Editor type can only be selected during creation and cannot be changed after saving.',
        'content_label' => 'Content',
        'content_placeholder' => 'Enter your front page content...',

        'custom_css_placeholder' => 'Enter custom CSS styles...',
        'custom_js_placeholder' => 'Enter custom JavaScript...',

        'preview_button' => 'Preview',
        'preview_help' => 'Opens the page as it is in this form, saved or not, in a new tab, as the site will show it.',

        'confirm_title' => 'Create Front Page',
        'confirm_message' => 'Create the front page content with the selected settings?',

        'create_success' => 'Front page content has been created.',

        'sidebar_open' => 'Open sidebar',
        'sidebar_close' => 'Close sidebar',

        'validation' => [
            'lang_required' => 'Please select a language.',
            'lang_in' => 'The selected language is not supported.',
            'editor_type_required' => 'Please select an editor type.',
            'editor_type_in' => 'The selected editor type is not valid.',
            'storage_type_required' => 'Please select a storage type.',
            'storage_type_in' => 'The selected storage type is not valid.',
            'content_max' => 'Content must not exceed 500,000 characters.',
            'custom_js_max' => 'JavaScript must not exceed 500,000 characters.',
            'custom_css_max' => 'CSS must not exceed 500,000 characters.',
        ],
    ],

    'edit' => [
        'script_authoring_denied' => 'This front page uses the HTML editor, which only an administrator may change. Its content, CSS and JavaScript are left as they are.',
        'heading' => 'Edit Front Page',
        'description' => 'Edit the front page content.',

        'meta_section' => 'Metadata',
        'revisions_section' => 'Revisions',
        'revisions_button' => 'Revision History',
        'storage_locked_help' => 'Storage type can only be selected at initial creation. To change it, reset and recreate.',
        'storage_file_path' => 'File path:',
        'editor_type_label' => 'Editor Type',
        'lang_label' => 'Language',
        'content_label' => 'Content',
        'content_placeholder' => 'Enter your front page content...',

        'custom_css_placeholder' => 'Enter custom CSS styles...',
        'custom_js_placeholder' => 'Enter custom JavaScript...',

        'preview_button' => 'Preview',
        'preview_help' => 'Opens the page as it is in this form, saved or not, in a new tab, as the site will show it.',

        'confirm_title' => 'Save Changes',
        'confirm_message' => 'Save the changes to the front page content?',

        'save_success' => 'Front page content has been updated.',
        'discard_file_success' => 'The file changes have been discarded. The files hold the applied content again.',
        'publish_file_success' => 'The file changes have been applied.',

        'sidebar_open' => 'Open sidebar',
        'sidebar_close' => 'Close sidebar',

        'preview_title' => 'Preview',
        'preview_show' => 'Show preview',
        'preview_hide' => 'Hide preview',
        'scroll_to_editor' => 'Scroll to editor',
        'scroll_to_preview' => 'Scroll to preview',
        'device_mobile' => 'Mobile',
        'device_tablet' => 'Tablet',
        'device_desktop' => 'Desktop',
        'device_free' => 'Free size',
        'preview_width' => 'Width',
        'preview_height' => 'Height',

        'reset_section_title' => 'Danger Zone',
        'reset_description' => 'Reset the front page content. This action cannot be undone.',
        'reset_button' => 'Reset',

        'validation' => [
            'content_max' => 'Content must not exceed 500,000 characters.',
            'custom_js_max' => 'JavaScript must not exceed 500,000 characters.',
            'custom_css_max' => 'CSS must not exceed 500,000 characters.',
        ],
    ],

    // The reset confirmation, shared by the master and edit screens
    'reset' => [
        'confirm_title' => 'Reset Front Page',
        'confirm' => 'Reset the front page? Its content, CSS, JavaScript and revision history are deleted, and so are its files when it is stored as files. This cannot be undone.',
        'button' => 'Reset',
    ],

    'settings' => [
        'heading' => 'Front Page Settings',
        'description' => 'Configure front page settings.',

        'publish_mode_help' => 'Applies when the front page is stored as a file. Changing it is recorded in the audit log.',
        'file_save_unavailable' => 'Show on file save can be chosen only in a development environment (APP_ENV is "local").',

        'front_page_display_label' => 'Front page display',
        'front_page_display_help' => 'Choose what the site front page (/) shows: the theme front page, a 403 that hides it, or a page supplied by an installed plugin. Changing it is recorded in the audit log.',
        'front_page_display_theme' => 'Theme front page',
        'front_page_display_forbidden' => 'Hidden (403)',

        'settings_updated' => 'Front page settings have been updated.',

        'confirm_title' => 'Save Settings',
        'confirm_message' => 'Save the front page settings?',
    ],

];
