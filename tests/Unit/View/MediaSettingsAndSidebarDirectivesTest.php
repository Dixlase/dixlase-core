<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

namespace Tests\Unit\View;

use PHPUnit\Framework\TestCase;

/**
 * The media settings form and the sidebar reset keep their logic in JS
 *
 * The strict Alpine build refuses getters and methods in an `x-data`
 * literal, `if` statements, and functions that exist only on `window`
 * (#1285).
 */
class MediaSettingsAndSidebarDirectivesTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../';

    private function source(string $path): string
    {
        $source = (string) file_get_contents(self::ROOT.$path);
        $this->assertNotSame('', $source, $path);

        return $source;
    }

    public function test_the_media_settings_form_uses_the_registered_component(): void
    {
        $view = $this->source('resources/views/admin/media/settings.blade.php');

        $this->assertStringContainsString('x-data="mediaSettings(', $view);
        $this->assertStringNotContainsString('get hasRiskyTypes', $view);
        $this->assertStringContainsString("Alpine.data('mediaSettings'", $this->source('resources/src/admin/media/js/settings.js'));
        $this->assertStringContainsString("import '../../admin/media/js/settings';", $this->source('resources/src/common/js/app.js'));
    }

    public function test_the_sidebar_reset_goes_through_an_event(): void
    {
        $view = $this->source('resources/views/admin/partials/sidebar.blade.php');

        $this->assertStringContainsString("@click=\"\$dispatch('sidebar-reset-confirmed')\"", $view);
        $this->assertStringContainsString('@sidebar-reset-confirmed.window="executeReset()"', $view);
        $this->assertStringNotContainsString('_sidebarExecuteReset', $view);
        $this->assertStringNotContainsString('_sidebarExecuteReset', $this->source('resources/src/admin/js/sidebar-edit.js'));
    }
}
