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

use PHPUnit\Framework\TestCase;

/**
 * The theme preview container names only what its own mixin defines, and
 * puts no assignment in a directive, which the strict Alpine build refuses
 * (#1220)
 */
class ThemePreviewContainerDirectivesTest extends TestCase
{
    private const VIEW = __DIR__.'/../../../resources/views/components/admin/theme-preview-container.blade.php';

    private function source(): string
    {
        return (string) file_get_contents(self::VIEW);
    }

    public function test_the_scale_label_calls_a_method_of_the_mixin(): void
    {
        $source = $this->source();

        $this->assertStringContainsString('x-text="previewScaleText()"', $source);
        $this->assertStringContainsString('previewScaleText() {', $source);
        $this->assertStringNotContainsString('previewScaleLabel', $source);
    }

    public function test_no_init_directive_assigns_to_the_element(): void
    {
        preg_match_all('/\sx-init="([^"]*)"/', $this->source(), $matches);

        $this->assertNotEmpty($matches[1]);
        foreach ($matches[1] as $expression) {
            $this->assertDoesNotMatchRegularExpression('/(?<![=!<>])=(?!=)/', $expression, $expression);
        }
        $this->assertStringContainsString('initPreviewTheme(el) {', $this->source());
    }
}
