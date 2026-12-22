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
 * The install screens keep their logic in registered components
 *
 * The strict Alpine build refuses several statements in one directive,
 * arrow functions, and getters or methods in an `x-data` literal (#1352).
 */
class InstallDirectivesTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../';

    private function source(string $path): string
    {
        $source = (string) file_get_contents(self::ROOT.$path);
        $this->assertNotSame('', $source, $path);

        return $source;
    }

    private function view(string $name): string
    {
        return $this->source('resources/views/install/'.$name.'.blade.php');
    }

    public function test_the_components_are_registered_and_loaded(): void
    {
        $script = $this->source('resources/src/install/js/install-data.js');

        foreach (['installCopy', 'installAdminUrl', 'installConfirm', 'installDatabase'] as $name) {
            $this->assertStringContainsString("Alpine.data('{$name}'", $script);
        }
        $this->assertStringContainsString("import './install-data';", $this->source('resources/src/install/js/app.js'));
    }

    public function test_the_complete_screen_copies_through_the_component(): void
    {
        $view = $this->view('complete');

        $this->assertStringContainsString("x-data=\"installCopy('site-url')\"", $view);
        $this->assertStringContainsString("x-data=\"installCopy('admin-url')\"", $view);
        $this->assertStringNotContainsString('navigator.clipboard', $view);
    }

    public function test_the_confirm_screen_starts_through_the_component(): void
    {
        $view = $this->view('confirm');

        $this->assertStringContainsString("x-data=\"installConfirm('installProgressModal')\"", $view);
        $this->assertStringContainsString('@submit="start()"', $view);
        $this->assertStringNotContainsString('$nextTick(', $view);
    }

    public function test_the_database_screen_uses_the_component(): void
    {
        $view = $this->view('database');

        $this->assertStringContainsString('x-data="installDatabase(', $view);
        $this->assertStringNotContainsString('$watch(', $view);
        $this->assertStringNotContainsString('async testDatabaseConnection', $view);
    }

    public function test_the_environment_screen_uses_the_admin_url_component(): void
    {
        $view = $this->view('environment');

        $this->assertSame(2, substr_count($view, 'x-data="installAdminUrl('));
        $this->assertStringNotContainsString('get fullUrl()', $view);
        $this->assertStringNotContainsString('copyUrl() {', $view);
        $this->assertStringContainsString('@change="pickPrefix($event)"', $view);
    }
}
