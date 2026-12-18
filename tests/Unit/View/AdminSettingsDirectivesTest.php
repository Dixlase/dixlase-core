<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The admin settings screens keep their logic in registered components
 *
 * The strict Alpine build refuses several statements in one directive, an
 * assignment to a DOM property, and a function that exists only on
 * `window` (#1254).
 */
class AdminSettingsDirectivesTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../';

    private const VIEWS = 'resources/views/admin/settings/';

    private function source(string $path): string
    {
        $source = (string) file_get_contents(self::ROOT.$path);
        $this->assertNotSame('', $source, $path);

        return $source;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function imageViews(): array
    {
        return [
            'add plugin' => ['plugins/add.blade.php'],
            'add theme' => ['themes/add.blade.php'],
            'plugin card' => ['plugins/partials/plugin-card.blade.php'],
            'theme card' => ['themes/partials/theme-card.blade.php'],
        ];
    }

    #[DataProvider('imageViews')]
    public function test_a_broken_image_falls_back_through_the_component(string $view): void
    {
        $source = $this->source(self::VIEWS.$view);

        $this->assertStringContainsString('x-data="imageFallback(', $source);
        $this->assertStringContainsString('x-on:error="useFallback()"', $source);
        $this->assertStringNotContainsString('$el.src', $source);
    }

    public function test_the_zip_forms_name_the_modal_they_open(): void
    {
        foreach (['plugins' => 'Plugin', 'themes' => 'Theme'] as $directory => $type) {
            $source = $this->source(self::VIEWS.$directory.'/add.blade.php');

            $this->assertStringContainsString("x-data=\"zipUpload('uploading{$type}Modal', 'uploading{$type}Name')\"", $source);
            $this->assertStringContainsString('@submit="showProgress()"', $source);
            $this->assertStringContainsString("uploading{$type}Name\"", $source);
        }
    }

    public function test_the_maintenance_preview_goes_through_the_bridge(): void
    {
        $this->assertStringContainsString(
            'x-on:click="$previewMaintenance()"',
            $this->source(self::VIEWS.'base/maintenance.blade.php')
        );
        $this->assertStringContainsString(
            "'previewMaintenance',",
            $this->source('resources/src/common/js/alpine-csp-bridge.js')
        );
    }

    public function test_the_components_are_registered_and_loaded(): void
    {
        $entry = $this->source('resources/src/common/js/app.js');

        foreach ([
            'imageFallback' => 'components/js/image-fallback',
            'zipUpload' => 'admin/settings/js/zip-upload',
        ] as $name => $module) {
            $this->assertStringContainsString(
                "Alpine.data('{$name}',",
                $this->source('resources/src/'.$module.'.js')
            );
            $this->assertStringContainsString("import '../../{$module}';", $entry);
        }
    }
}
