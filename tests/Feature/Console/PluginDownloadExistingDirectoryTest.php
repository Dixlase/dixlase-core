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

namespace Tests\Feature\Console;

use App\Models\ExtensionSource;
use App\Services\Extension\ExtensionSourceManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Mockery;
use Tests\TestCase;
use ZipArchive;

/**
 * dls:plugin:download --extract never replaces a plugin directory that is
 * already there (issue #1494). The plugins directory points at a throwaway
 * tree, so nothing is written under the checkout's plugins/.
 */
class PluginDownloadExistingDirectoryTest extends TestCase
{
    private string $dir;

    private string $pluginsRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/plugin-download-'.uniqid('', true));
        $this->pluginsRoot = $this->dir.'/plugins';
        File::ensureDirectoryExists($this->pluginsRoot);
        config(['plugins.plugins_directory' => $this->pluginsRoot]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_extract_refuses_an_existing_plugin_directory(): void
    {
        $existing = $this->pluginsRoot.'/AcmePlugin';
        File::ensureDirectoryExists($existing);
        File::put($existing.'/plugin.json', '{"package":"AcmePlugin","version":"1.0.0"}');
        $before = md5_file($existing.'/plugin.json');

        $this->fakeDownload('AcmePlugin');

        $this->assertSame(1, Artisan::call('dls:plugin:download', ['slug' => 'acme-plugin', '--extract' => true]));
        $this->assertStringContainsString('dls:plugin:update', Artisan::output());
        $this->assertSame($before, md5_file($existing.'/plugin.json'));
        $this->assertFileDoesNotExist($existing.'/README.md');
    }

    public function test_extract_places_a_new_plugin_under_the_plugins_directory(): void
    {
        $this->fakeDownload('AcmePlugin');

        $code = Artisan::call('dls:plugin:download', ['slug' => 'acme-plugin', '--extract' => true]);
        $this->assertSame(0, $code);
        $this->assertFileExists($this->pluginsRoot.'/AcmePlugin/plugin.json');
        $this->assertFileExists($this->pluginsRoot.'/AcmePlugin/README.md');
    }

    private function fakeDownload(string $root): void
    {
        $zipPath = $this->dir.'/'.$root.'.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString($root.'/README.md', 'readme');
        $zip->addFromString($root.'/plugin.json', (string) json_encode(['package' => $root, 'version' => '2.0.0']));
        $zip->close();

        $source = new ExtensionSource(['name' => 'Test source']);
        $manager = Mockery::mock(ExtensionSourceManager::class);
        $manager->shouldReceive('downloadWithSource')
            ->once()
            ->andReturn(['path' => $zipPath, 'source' => $source, 'slug' => 'acme-plugin', 'extension_type' => 'plugin']);
        $manager->shouldReceive('resolveSourceLinkage')->andReturn(['source_id' => 7]);
        $this->app->instance(ExtensionSourceManager::class, $manager);
    }
}
