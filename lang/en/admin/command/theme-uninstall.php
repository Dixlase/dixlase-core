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
    'description' => 'Uninstall a theme (files will be preserved)',
    'theme_name_prompt' => 'The name of the theme to uninstall',
    'theme_not_found' => 'Theme \':themeName\' not found in the database.',
    'not_installed' => 'Theme \':themeName\' is not installed.',
    'cannot_uninstall_enabled' => 'Cannot uninstall enabled theme \':themeName\'.',
    'disable_first' => 'Please switch to a different theme with `dls:theme:switch` before uninstalling this one.',
    'confirmation' => 'Are you sure you want to uninstall theme \':themeName\'?',
    'cancelled' => 'Uninstallation cancelled.',
    'uninstalled' => 'Uninstalled theme: :themeName',
    'files_preserved' => 'Theme files and directory have been preserved.',
    'delete_hint' => 'To delete the files, run `php artisan dls:theme:delete <directory>` command.',
    'rollback_confirm' => 'Do you want to delete database tables related to theme \':themeName\'?',
    'rollback_running' => 'Rolling back theme migrations...',
    'rollback_done' => 'Theme migrations rolled back.',
    'rollback_nothing' => 'The theme has no migrations to roll back.',
    'rollback_skipped' => 'Database rollback was skipped.',
    'rollback_failed' => 'Could not delete the database tables of theme \':themeName\': :error. The theme was not uninstalled, and its tables (or some of them) remain.',
];
