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
    'active_theme_cannot_uninstall' => 'Active theme cannot be uninstalled.',
    'default_theme_cannot_uninstall' => 'Default theme cannot be uninstalled.',
    'theme_deletion_failed' => 'Theme deletion failed.',
    'theme_deletion_failed_with_reason' => 'Theme deletion failed: ',
    'theme_installation_failed' => 'Theme installation failed.',
    'theme_install_blocked' => 'This theme was not installed: its scan resolved to Blocked under the current extension security settings. Scan the theme to see the reasons.',
    'theme_installation_failed_with_reason' => 'Theme installation failed: ',
    'theme_successfully_deleted' => 'Theme successfully deleted.',
    'theme_successfully_installed' => 'Theme successfully installed.',
    'theme_asset_build_failed' => 'The theme was installed, but building its screen files (:command) failed, so its pages may be missing JavaScript and CSS. The npm output is in the log. To try again, run: php artisan dls:theme:build :directory',
    'theme_switch_failed' => 'Theme switch failed.',
    'theme_switch_blocked' => 'This theme was not activated: its scan resolved to Blocked under the current extension security settings. Scan the theme to see the reasons.',
    'theme_switch_failed_with_reason' => 'Theme switch failed: ',
    'theme_switched' => 'Theme switched.',
    'theme_uninstallation_failed' => 'Theme uninstallation failed: ',
    'theme_uninstallation_failed_general' => 'Theme uninstallation failed.',
    'theme_uninstall_rollback_failed' => 'The theme\'s database tables could not be deleted, so the theme was not uninstalled. Its tables (or some of them) remain. See the log for details.',
    'theme_uninstalled' => 'Theme uninstalled.',
    'theme_upload_completed_install_from_list' => 'Theme upload completed. Please install from the list.',
    'theme_upload_failed' => 'Theme upload failed: ',
    'zip_extraction_failed' => 'Failed to extract ZIP file.',
];
