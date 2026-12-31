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
    // Admin Panel
    'admin_panel' => 'Admin Panel',

    // Basic Operations
    'create' => 'Create',
    'add' => 'Add',
    'edit' => 'Edit',
    'save' => 'Save',
    'saved' => 'Saved',
    'update' => 'Update',
    'delete' => 'Delete',
    // Tooltip on save / delete / danger-zone action buttons when the
    // current user only has view permission on this menu. Shown via the
    // button's native `title` attribute — the button also carries the
    // HTML `disabled` state so the click never fires.
    'view_only_action_disabled' => 'View-only permission — this action is disabled',
    'view_only_page_notice' => 'This page is view-only. Changes cannot be saved.',
    'copy' => 'Copy',
    'copied' => 'Copied',
    'all' => 'All',
    'none' => 'None',
    'or' => 'or',

    // Labels
    'required' => 'Required',
    'optional' => 'Optional',
    'characters' => ':count characters',

    // Member Related
    'account_name' => 'Account Name',
    'display_name' => 'Display Name',

    // System Operations
    'settings' => 'Settings',
    'profile' => 'Profile',
    'language_timezone' => 'Language & Timezone Settings',
    'clear' => 'Clear',
    'cancel' => 'Cancel',
    'confirm' => 'Confirm',

    // CSRF / Session Expired
    'csrf' => [
        'title' => 'Session Expired',
        'message' => 'Your session has expired due to inactivity. Please reload the page and try again.',
        'reload' => 'Reload Page',
    ],

    // Form Operations
    'submit' => 'Submit',
    'send' => 'Send',
    'sending' => 'Sending',
    'reset' => 'Reset',
    'resend' => 'Resend',
    'logout' => 'Logout',

    // Navigation
    'back' => 'Back',
    'next' => 'Next',
    'previous' => 'Previous',
    'page_of' => 'Page :current of :last',
    'close' => 'Close',
    'later' => 'Later',
    'finish' => 'Finish',
    'index' => 'Index',
    'select' => 'Select',
    'please_select' => 'Please select',
    'new' => 'New',
    'view_site' => 'View Site',
    'design' => 'Design',

    // Search & Display
    'search' => 'Search',
    'loading' => 'Loading',
    'preview' => 'Preview',

    // File Operations
    'upload' => 'Upload',
    'download' => 'Download',

    // System Operations
    'install' => 'Install',
    'uninstall' => 'Uninstall',
    'enable' => 'Enable',
    'disable' => 'Disable',
    'execute' => 'Execute',

    // Authentication
    'login' => 'Login',
    'logout' => 'Logout',
    'back_to_site' => 'Back to Site',

    // Confirmation & Response
    'yes' => 'Yes',
    'no' => 'No',
    'ok' => 'OK',
    'processing' => 'Processing...',
    'error_occurred' => 'An error occurred',

    // Status & Attributes
    'required' => 'Required',
    'optional' => 'Optional',
    'default_method' => 'Default',
    'enabled' => 'Enabled',
    'disabled' => 'Disabled',
    'active' => 'Active',
    'inactive' => 'Inactive',
    'not_installed' => 'Not Installed',
    'no_description' => 'No description available',
    'available_methods' => 'available methods',
    'basic_info' => 'Basic Information',
    'contact_info' => 'Contact Information',
    'other_info' => 'Other Information',
    'account_settings' => 'Account Settings',

    // Theme
    'auto' => 'Auto',
    'light' => 'Light',
    'dark' => 'Dark',

    // Language
    'ja' => 'Japanese',
    'en' => 'English',

    // Account Types
    'account_types' => [
        'member' => 'Member',
        'user' => 'User',
    ],
    // Roles & Permissions
    'permissions' => 'Permissions',
    'role' => 'Role',

    // Basic Attributes
    // Basic Information
    'id' => 'ID',
    'name' => 'Name',
    'title' => 'Title',
    'description' => 'Description',
    'details' => 'Details',
    'version' => 'Version',
    'author' => 'Author',
    'license' => 'License',
    'unknown' => 'Unknown',
    'value' => 'Value',
    'status' => 'Status',

    // Authentication Information
    'email' => 'Email',
    'password' => 'Password',
    'password_confirmation' => 'Password Confirmation',

    // Contact Information
    'address' => 'Address',
    'phone' => 'Phone',
    'fax' => 'FAX',
    'url' => 'URL',

    // Personal Information
    'gender' => 'Gender',
    'gender_male' => 'Male',
    'gender_female' => 'Female',
    'gender_non_binary' => 'Non-binary',
    'gender_other' => 'Other',
    'prefer_not_to_say' => 'Prefer not to say',
    'birthday' => 'Birthday',
    'name_info' => 'Name Information',

    // Dangerous Operations
    'danger_zone' => 'Danger Zone',
    'send_password_reset_link' => 'Send Password Reset Link',

    // File Related
    'file_name' => 'File Name',
    'file_type' => 'File Type',
    'file_size' => 'File Size',
    'dimensions' => 'Dimensions',
    'upload_date' => 'Upload Date',
    'uploaded_by' => 'Uploaded By',

    // Media Related
    'select_media' => 'Select Media',
    'all_types' => 'All Types',
    'images' => 'Images',
    'videos' => 'Videos',
    'documents' => 'Documents',
    'items_selected' => 'items selected',
    'no_media_found' => 'No media found',
    'error_loading_media' => 'Failed to load media',
    'caption' => 'Caption',
    'caption_placeholder' => 'Enter a caption for the file',
    'alt_text' => 'Alt Text',
    'alt_text_placeholder' => 'Enter alternative text for the file (for accessibility)',
    'description_placeholder' => 'Enter detailed description of the media',

    // Content Related
    'content' => 'Content',
    'slug' => 'Slug',
    'slug_help' => 'Used in URL (e.g., /pages/about-us). Auto-generated from title if empty.',
    'auto_generate' => 'Auto Generate',
    'published_at' => 'Published At',
    'page_url' => 'Page URL',

    // Design & Display
    'color' => 'Color',
    'font' => 'Font',
    'admin_theme' => 'Admin Theme',
    'appearance_mode' => 'Appearance Mode',

    // System Settings
    'site_name' => 'Site Name',
    'locale' => 'Language',
    'timezone' => 'Timezone',
    'maintenance_mode' => 'Maintenance Mode',
    'maintenance_message' => 'Maintenance Message',

    // UI Elements
    'actions' => 'Actions',
    'required_fields' => 'Required Fields',
    'preview' => 'Preview',

    // Messages & Status
    'warning' => 'Warning',
    'info' => 'Information',
    'error' => 'Error',
    'unknown' => 'Unknown',

    // Time Units
    'created_at' => 'Created At',
    'updated_at' => 'Updated At',
    'deleted_at' => 'Deleted At',
    'minutes' => 'minutes',
    'seconds' => 'seconds',
    'times' => 'times',
    'hours' => 'hours',
    'days' => 'days',
    // Search & Filter Related
    'search_keyword' => 'Keyword',
    'role_filter' => 'Role',
    'status_filter' => 'Status',
    'clear_button' => 'Clear',

    // Filter Options
    'filters' => [
        'all_roles' => 'All Roles',
        'all_statuses' => 'All Statuses',
        'search_keyword' => 'Keyword',
        'role_filter' => 'Role Filter',
        'status_filter' => 'Status Filter',
        'clear_button' => 'Clear',
    ],

    // Log Related
    'operation' => 'Operation',
    'method' => 'Method',
    'uri' => 'URI',
    'route' => 'Route',
    'controller' => 'Controller',
    'ip' => 'IP Address',
    'user_agent' => 'User Agent',
    'time' => 'Time',
    'admin_logs' => 'Admin Logs',
    'front_logs' => 'Front-end Logs',
    'error_log' => 'Error Log',
    'login_log' => 'Login Log',

    // Save Confirmation Dialog (Detailed)
    'save_confirmation_title' => 'Save Confirmation',
    'delete_confirmation_title' => 'Delete Confirmation',
    'save_confirmation_message' => 'Do you want to save the changes?',
    'update_confirmation_title' => 'Update Confirmation',
    'update_confirmation_message' => 'Do you want to update the settings with this content?',

    'login_notification' => 'Login Notification',

    // Global Setting Control Messages (Account Type Support)
    'global_setting_controlled' => [
        'two_fa' => 'This setting is controlled by the :account_type global settings and cannot be changed.',
    ],

    // Profile & Settings Common Items
    'account_verification_success' => 'Account verification completed.',
    'account_settings' => 'Account Settings',
    'notification_settings' => 'Notification Settings',
    'two_fa_settings' => 'Two-Factor Authentication Settings',
    'password_settings' => 'Password Settings',
    'management_operations' => 'Management Operations',
    'appearance_settings' => 'Appearance Settings',
    'language_settings' => 'Language Settings',
    // Authentication Method Related
    'available_methods' => 'available methods',

    // Validation Attributes (common items used across pages)
    'attributes' => [
        'name' => 'name',
        'email' => 'email address',
        'password' => 'password',
        'password_confirmation' => 'password confirmation',
        'current_password' => 'current password',
        'new_password' => 'new password',
        'new_password_confirmation' => 'new password confirmation',
        'appearance' => 'appearance settings',
        'login_notification_mode' => 'login notification settings',
        'two_fa_mode' => 'two-factor authentication settings',
        'two_fa_method' => 'two-factor authentication method',
        'title' => 'title',
        'content' => 'content',
        'description' => 'description',
    ],

    // Languages
    'language' => 'Language',
    'languages' => [
        'ja' => '日本語',
        'en' => 'English',
    ],

    // Publish Status
    'publish_status' => [
        'draft' => 'Draft',
        'published' => 'Published',
        'scheduled' => 'Scheduled',
    ],

    // Content Storage
    'content_publish_mode' => [
        'label' => 'How file changes are applied',
        'admin' => 'Apply from the admin',
        'admin_description' => 'The site shows the last applied version. A change made to the file is listed on the edit screen and reaches the site when it is applied there. Recommended.',
        'file_save' => 'Show on file save',
        'file_save_description' => 'For a development environment. The site shows the files as they are, so a change made to a file shows at once, the custom CSS and JS and an HTML body included. The change still waits to be applied: it counts in the banner of changes waiting to be applied until it is applied from the edit screen. Takes effect only when APP_ENV is "local"; anywhere else the site shows the last applied version, as under applying from the admin.',
        'in_effect_local' => 'This is a development environment (APP_ENV is "local"). Under showing on file save, the site shows every change to the files at once, the custom CSS and JS and an HTML body included. Each change still has to be applied from the edit screen, and the banner of changes waiting to be applied counts it until then. In any other environment the site shows the last applied version.',
        'not_in_effect' => 'This is not a development environment (APP_ENV is not "local"), so the site shows the last applied version whatever is chosen here, and changes to the files wait to be applied. Showing on file save takes effect only in a development environment.',
    ],

    'file_changes' => [
        'title' => 'The files have changes that are not applied yet',
        'description' => 'These changes were made to the files outside the admin. The site keeps showing the previous content until they are applied. Applying does not change the status: a draft stays hidden.',
        'published' => 'Applied',
        'file' => 'File',
        'publish' => 'Apply',
        'confirm_title' => 'Apply the file changes',
        'confirm_message' => 'Apply the changes made to the files? If the record is published, the site shows them at once.',
        'view_only' => 'You can view these changes, but applying them needs edit permission.',
        'discard' => 'Discard',
        'discard_confirm_title' => 'Discard the file changes',
        'discard_confirm_message' => 'Discard the file changes and write the applied content back to the files? The site does not change. Discarded changes cannot be recovered.',
        'nothing_to_discard' => 'The files hold no change to discard.',
        'locked' => 'This content cannot be edited until the changes are applied or discarded.',
        'save_blocked' => 'The file changes waiting to be applied kept this from being saved. Apply or discard them first.',
        'nothing_to_publish' => 'The files have no changes to apply.',
        'part_content' => 'Content',
        'part_custom_css' => 'Custom CSS',
        'part_custom_js' => 'Custom JS',
        'front_page' => 'Front page',
        'scheduler_stopped_title' => 'The scheduler (cron) is not running',
        'scheduler_stopped_message' => 'A change made to the files is found only when a page or an edit screen that shows it is opened, so the dashboard and the notification mail can lag behind the files. Set up cron to run `php artisan schedule:run` every minute.',
    ],

    'content_storage' => [
        'label' => 'Content Storage Method',
        'database' => 'Database',
        'database_description' => 'Store in database. Edit directly from admin panel.',
        'file' => 'File',
        'file_description' => 'Store as file. Edit directly with local editor.',
        'file_info_title' => 'File Storage Path',
        'file_info_description' => 'Content will be stored as a file. You can edit it directly at:',
        'gui_db_only' => 'GUI editor supports database storage only',
    ],

    // Content Editor
    'content_editor' => [
        'label' => 'Editor Type',
        'gui' => 'GUI Editor',
        'gui_description' => 'Intuitive drag & drop editing.',
        'gui_coming_soon' => 'GUI editor is coming soon',
        'coming_soon_badge' => 'Coming Soon',
        'advanced_badge' => 'Advanced',
        'markdown' => 'Markdown',
        'markdown_description' => 'Write in Markdown syntax. Preview available.',
        'markdown_editor' => 'Markdown Editor',
        'html' => 'HTML',
        'html_description' => 'Write HTML tags directly. Full control.',
        'blade' => 'Blade',
        'blade_description' => 'Write in Laravel Blade syntax. Dynamic content support.',
        'blade_warning' => '⚠️ Blade templates are powerful but have security risks. Only trusted administrators should use this.',
        'preview' => 'Preview',
        'gui_unavailable' => 'GUI editor content exists but no editor plugin is installed. Install a GUI editor plugin to edit this content.',
        'gui_editor_selection' => 'GUI Editor',
        'gui_editor_selection_description' => 'Select the GUI editor plugin to use for content editing.',
        'no_gui_editor' => 'No GUI editor plugin installed',
    ],

    // Meta Information
    'meta_description' => 'Meta Description',
    'ogp_image' => 'OGP Image',

    // Operation Risk Level (Foundation for β version step-up authentication)
    'operation_risk_level' => [
        'low' => 'Low',
        'low_description' => 'View and reference only operations',
        'medium' => 'Medium',
        'medium_description' => 'Edit and update operations',
        'high' => 'High',
        'high_description' => 'Delete and important setting change operations',
        'critical' => 'Critical',
        'critical_description' => 'System settings, security settings, and API key operations',
        'dangerous_operation' => 'Dangerous Operation',
        'critical_operation' => 'Critical Operation',
        'requires_step_up_auth' => 'Additional Authentication Required',
        'step_up_auth_description' => 'Additional authentication is required to perform this operation',
    ],

    // Login Identifier Mode
    'login_identifier_mode' => [
        'email_only' => 'Email Only',
        'email_only_description' => 'Only email address is accepted for login (most secure)',
        'email_or_account_name' => 'Email or Account Name',
        'email_or_account_name_description' => 'Both email address and account name are accepted for login',
        'account_name_only' => 'Account Name Only',
        'account_name_only_description' => 'Only account name is accepted for login',
    ],

    // Passkey Mode Settings
    'passkey_mode' => [
        'label' => 'Passkey Settings',
        'options' => [
            'disabled' => 'Disabled',
            'enabled' => 'Enabled',
            'use_profile_setting' => 'Follow Profile Settings',
        ],
        'descriptions' => [
            'disabled' => 'Passkey authentication is not available',
            'enabled' => 'Passkey authentication is always available',
            'use_profile_setting' => 'Members can configure individually',
        ],
        'help' => [
            'global' => 'Configure passkey authentication availability for all members',
            'global_toggle' => 'When enabled, all members can register and use passkey devices for authentication',
            'profile_forced_disabled' => 'Passkey authentication is disabled by global settings',
            'profile_forced_enabled' => 'Passkey authentication is enabled by global settings',
            'profile_editable' => 'You can configure passkey authentication availability',
        ],
    ],

    'source_code' => 'Source',
    'source_code_title' => 'Get the source code of this Dixlase instance (AGPL §13)',

    // Generic labels
    'filter' => 'Filter',
    'codes' => 'codes',
    'done' => 'Done',
    'open_settings' => 'Open settings',
    'close_settings' => 'Close settings',
    'delete_confirmation_message' => 'Are you sure you want to delete this? This action cannot be undone.',

    // Generic errors
    'errors' => [
        'unauthorized' => 'You are not authorized to perform this action.',
    ],
];
