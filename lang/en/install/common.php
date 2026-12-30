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
    'title' => 'Installation',
    'header' => 'Dixlase Installation',

    // Common Buttons
    'back' => 'Back',
    'next' => 'Next',
    'show_details' => 'Show details',
    'opens_in_new_tab' => '(opens in a new tab)',
    'back_button' => 'Back',

    // Step Display
    'step_of_total' => 'Step :current of :total',

    // Status Display
    'ok' => 'OK',
    'failed' => 'FAILED',
    'enabled' => 'Enabled',
    'disabled' => 'Disabled',
    'none' => 'None',
    'not_executed' => 'Not Executed',

    // Required/Recommended/Optional
    'required' => 'Required',
    'recommended' => 'Recommended',
    'optional' => 'Optional',
    'not_required' => 'Not Required',
    'not_installed' => 'Not Installed',

    // Languages
    'languages' => [
        'en' => 'English',
        'ja' => 'Japanese',
    ],

    // Layout Related
    'installation_progress' => 'Installation Progress',
    'language_selection' => 'Language Selection',
    'language_changed' => 'Language changed.',
    'error_label' => 'Error',
    'validation_errors' => 'Validation Errors',
    'form_navigation' => 'Form Navigation',
    'back_to_previous_step' => 'Back to previous step',

    // Tooltips
    'tooltip_generate' => 'Generate password automatically',
    'tooltip_copy' => 'Copy password',
    'tooltip_toggle' => 'Toggle password visibility',
    'tooltip_test_db' => 'Please run database connection test.',

    // Error Messages
    'missing_required_fields' => 'Required fields are missing. Please restart the installation process from the beginning.',
    'please_complete_previous_steps' => 'Please complete the previous steps first.',
    'please_complete_this_step' => 'Please complete this step.',
    'password_paste_error' => 'Pasting is not allowed in the password confirmation field. Please type it manually.',
    'required_issues' => 'There are issues with required items. Please resolve the above issues to continue installation.',
    'connection_test_throttled' => 'Too many connection tests. Please try again in :seconds seconds.',
];
