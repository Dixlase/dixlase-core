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

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The shared Alpine components are registered on every page that loads the
 * common entry, and never under the name of the `<x-ui-modal>` factory
 * (#1354).
 */
class SharedAlpineDataRegistrationTest extends TestCase
{
    private const ROOT = __DIR__.'/../../';

    private function source(string $path): string
    {
        $source = (string) file_get_contents(self::ROOT.$path);
        $this->assertNotSame('', $source, $path);

        return $source;
    }

    public function test_the_common_entry_registers_them_before_alpine_starts(): void
    {
        $entry = $this->source('resources/src/common/js/app.js');

        $register = strpos($entry, 'registerSharedAlpineData(Alpine);');
        $start = strpos($entry, 'Alpine.start();');

        $this->assertNotFalse($register);
        $this->assertNotFalse($start);
        $this->assertLessThan($start, $register);
    }

    public function test_the_shared_set_does_not_replace_the_modal_factory(): void
    {
        $shared = $this->source('resources/src/common/js/alpine-data/index.js');

        foreach (['accordion', 'toggle', 'tabs', 'clipboardCopy'] as $name) {
            $this->assertStringContainsString("Alpine.data('{$name}', {$name});", $shared);
        }
        $this->assertStringNotContainsString("Alpine.data('modal'", $shared);
        $this->assertStringContainsString("'modal',", $this->source('resources/src/common/js/alpine-csp-bridge.js'));
    }
}
