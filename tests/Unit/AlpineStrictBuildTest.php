<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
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

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Core ships only the strict Alpine build, @alpinejs/csp (#589).
 *
 * The standard build evaluates directive expressions with new Function(),
 * which needs 'unsafe-eval' in script-src. One entry importing it would
 * bring that back for every page the entry is on.
 */
class AlpineStrictBuildTest extends TestCase
{
    public function test_no_core_script_imports_the_standard_alpine_build(): void
    {
        $root = dirname(__DIR__, 2).'/resources/src';
        $offenders = [];

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            if (! preg_match('/\.(js|mjs|ts)$/', $file->getFilename())) {
                continue;
            }

            if (preg_match('/\bfrom\s+[\'"]alpinejs[\'"]|import\(\s*[\'"]alpinejs[\'"]\s*\)/', (string) file_get_contents($file->getPathname()))) {
                $offenders[] = str_replace($root.'/', '', $file->getPathname());
            }
        }

        $this->assertSame([], $offenders, "Import Alpine from '@alpinejs/csp', not 'alpinejs'");
    }

    public function test_the_standard_alpine_build_is_not_a_dependency(): void
    {
        $package = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/package.json'), true);

        $this->assertArrayNotHasKey('alpinejs', $package['dependencies'] ?? []);
        $this->assertArrayNotHasKey('alpinejs', $package['devDependencies'] ?? []);
        $this->assertArrayHasKey('@alpinejs/csp', $package['dependencies'] ?? []);
    }
}
