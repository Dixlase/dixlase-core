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

namespace Tests\Unit\Services\Extension;

use App\Models\Plugin;
use App\Models\Theme;
use App\Services\Extension\ExtensionSlugConflicts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Audit, signature and health results are keyed by slug, so a directory
 * declaring a slug another directory claims must be found and kept from
 * borrowing the other one's results (dixlase-core#1576).
 *
 * The trees live under storage/framework/testing, never in plugins/ or themes/.
 */
class ExtensionSlugConflictsTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/slug-conflicts-'.uniqid());
        File::ensureDirectoryExists($this->root.'/plugins');
        File::ensureDirectoryExists($this->root.'/themes');
        config([
            'plugins.plugins_directory' => $this->root.'/plugins',
            'themes.theme_directory' => $this->root.'/themes',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    private function plugin(string $directory, ?string $slug): void
    {
        File::ensureDirectoryExists($this->root.'/plugins/'.$directory);
        File::put($this->root.'/plugins/'.$directory.'/plugin.json', json_encode(array_filter(['name' => $directory, 'slug' => $slug])));
    }

    private function theme(string $directory, ?string $slug): void
    {
        File::ensureDirectoryExists($this->root.'/themes/'.$directory);
        File::put($this->root.'/themes/'.$directory.'/theme.json', json_encode(array_filter(['name' => $directory, 'slug' => $slug])));
    }

    private function installPlugin(string $directory, string $slug): void
    {
        Plugin::create([
            'name' => $directory,
            'package_name' => 'example/'.strtolower($directory),
            'directory' => $directory,
            'namespace' => 'Plugins\\'.$directory,
            'slug' => $slug,
            'version' => '1.0.0',
            'installed_at' => now(),
        ]);
    }

    public function test_distinct_slugs_are_not_conflicts(): void
    {
        $this->plugin('ExampleSeo', 'example-seo');
        $this->plugin('ExampleBlog', 'example-blog');

        $this->assertSame([], app(ExtensionSlugConflicts::class)->forPlugins());
    }

    public function test_a_directory_declaring_an_installed_plugins_slug_is_a_conflict_and_the_installed_one_is_not(): void
    {
        $this->plugin('ExampleSeo', 'example-seo');
        $this->plugin('Lookalike', 'example-seo');
        $this->installPlugin('ExampleSeo', 'example-seo');

        $this->assertSame(
            ['Lookalike' => ['slug' => 'example-seo', 'owner' => 'ExampleSeo']],
            app(ExtensionSlugConflicts::class)->forPlugins(),
        );
    }

    public function test_the_installed_directory_is_matched_without_regard_to_case(): void
    {
        $this->plugin('ExampleSeo', 'example-seo');
        $this->plugin('Lookalike', 'example-seo');
        $this->installPlugin('EXAMPLESEO', 'example-seo');

        $this->assertSame(['Lookalike'], array_keys(app(ExtensionSlugConflicts::class)->forPlugins()));
    }

    public function test_when_no_claimant_is_installed_every_claimant_is_a_conflict(): void
    {
        $this->plugin('First', 'shared-slug');
        $this->plugin('Second', 'shared-slug');

        $conflicts = app(ExtensionSlugConflicts::class)->forPlugins();

        $this->assertSame(['First', 'Second'], array_keys($conflicts));
        $this->assertNull($conflicts['First']['owner']);
    }

    public function test_a_manifest_without_a_slug_uses_the_slug_derived_from_its_directory(): void
    {
        $this->plugin('ExampleSeo', null);
        $this->plugin('Lookalike', 'example-seo');
        $this->installPlugin('ExampleSeo', 'example-seo');

        $this->assertSame(['Lookalike'], array_keys(app(ExtensionSlugConflicts::class)->forPlugins()));
    }

    public function test_move_aside_copies_are_ignored(): void
    {
        $this->plugin('ExampleSeo', 'example-seo');
        $this->plugin('ExampleSeo.stale.20260101-000000', 'example-seo');

        $this->assertSame([], app(ExtensionSlugConflicts::class)->forPlugins());
    }

    public function test_a_directory_declaring_an_installed_themes_slug_is_a_conflict(): void
    {
        $this->theme('ExampleTheme', 'example-theme');
        $this->theme('Lookalike', 'example-theme');
        Theme::create([
            'name' => 'Example Theme',
            'slug' => 'example-theme',
            'directory' => 'ExampleTheme',
            'package_name' => 'example/example-theme',
            'version' => '1.0.0',
            'has_settings' => false,
        ]);

        $this->assertSame(
            ['Lookalike' => ['slug' => 'example-theme', 'owner' => 'ExampleTheme']],
            app(ExtensionSlugConflicts::class)->forThemes(),
        );
    }

    public function test_the_rescan_command_reports_a_conflict(): void
    {
        $this->plugin('ExampleSeo', 'example-seo');
        $this->plugin('Lookalike', 'example-seo');
        $this->installPlugin('ExampleSeo', 'example-seo');

        $this->artisan('dls:extensions:rescan')
            ->expectsOutputToContain('plugin directory Lookalike declares the slug example-seo, which ExampleSeo already uses.');
    }
}
