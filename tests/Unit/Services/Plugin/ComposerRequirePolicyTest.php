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

declare(strict_types=1);

namespace Tests\Unit\Services\Plugin;

use App\Services\Plugin\ComposerRequirePolicy;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * A plugin may require only php, ext-* and dixlase/* (dixlase-core#615).
 *
 * Core never installs a plugin's Composer dependencies, so anything else in
 * `require` works only while core happens to ship it.
 */
class ComposerRequirePolicyTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/composer-require-'.uniqid());
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    public function test_the_platform_and_dixlase_packages_are_allowed(): void
    {
        $this->assertTrue(ComposerRequirePolicy::isAllowed('php'));
        $this->assertTrue(ComposerRequirePolicy::isAllowed('ext-intl'));
        $this->assertTrue(ComposerRequirePolicy::isAllowed('dixlase/dixlase-core'));
        $this->assertTrue(ComposerRequirePolicy::isAllowed('Dixlase/Something'));
    }

    public function test_any_other_package_is_not(): void
    {
        $this->assertFalse(ComposerRequirePolicy::isAllowed('league/commonmark'));
        $this->assertFalse(ComposerRequirePolicy::isAllowed('laravel/framework'));
        $this->assertFalse(ComposerRequirePolicy::isAllowed('dixlase-fork/core'));
        $this->assertFalse(ComposerRequirePolicy::isAllowed('phpext-foo/bar'));
    }

    public function test_disallowed_lists_only_the_packages_outside_the_rule_in_declared_order(): void
    {
        $this->assertSame(
            ['league/commonmark', 'guzzlehttp/guzzle'],
            ComposerRequirePolicy::disallowed(['require' => [
                'php' => '^8.3',
                'league/commonmark' => '^2.4',
                'ext-mbstring' => '*',
                'dixlase/dixlase-core' => '^0.3',
                'guzzlehttp/guzzle' => '^7.0',
            ]]),
        );
    }

    public function test_require_dev_is_not_checked(): void
    {
        $this->assertSame([], ComposerRequirePolicy::disallowed([
            'require' => ['php' => '^8.3'],
            'require-dev' => ['phpunit/phpunit' => '^11.0'],
        ]));
    }

    public function test_a_missing_or_malformed_require_yields_nothing(): void
    {
        $this->assertSame([], ComposerRequirePolicy::disallowed([]));
        $this->assertSame([], ComposerRequirePolicy::disallowed(['require' => 'league/commonmark']));
    }

    public function test_it_reads_the_composer_json_in_a_plugin_directory(): void
    {
        File::put($this->dir.'/composer.json', json_encode(['require' => [
            'php' => '^8.3',
            'some/dependency' => '^1.2',
        ]]));

        $this->assertSame(['some/dependency'], ComposerRequirePolicy::disallowedInDirectory($this->dir));
    }

    public function test_a_missing_or_broken_composer_json_yields_nothing(): void
    {
        $this->assertSame([], ComposerRequirePolicy::disallowedInDirectory($this->dir));

        File::put($this->dir.'/composer.json', '{ not json');
        $this->assertSame([], ComposerRequirePolicy::disallowedInDirectory($this->dir));
    }
}
