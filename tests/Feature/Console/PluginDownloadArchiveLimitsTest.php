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
 * `dls:plugin:download --extract` checks the archive against
 * config('plugins.archive_limits') before it writes anything.
 */
class PluginDownloadArchiveLimitsTest extends TestCase
{
    private string $dir;

    private string $pluginsRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/plugin-download-limits-'.uniqid('', true));
        $this->pluginsRoot = $this->dir.'/plugins';
        File::ensureDirectoryExists($this->pluginsRoot);
        config(['plugins.plugins_directory' => $this->pluginsRoot]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_extract_refuses_an_archive_over_the_limits(): void
    {
        config(['plugins.archive_limits' => [
            'max_uncompressed_bytes' => 256 * 1024 * 1024,
            'max_entries' => 20000,
            'max_compression_ratio' => 100,
        ]]);
        $this->fakeDownload('AcmePlugin', str_repeat('a', 1024 * 1024));

        $this->assertSame(1, Artisan::call('dls:plugin:download', ['slug' => 'acme-plugin', '--extract' => true]));
        $this->assertStringContainsString('compressed', Artisan::output());
        $this->assertDirectoryDoesNotExist($this->pluginsRoot.'/AcmePlugin');
    }

    public function test_extract_still_places_an_ordinary_archive(): void
    {
        $this->fakeDownload('AcmePlugin', bin2hex(random_bytes(512)));

        $this->assertSame(0, Artisan::call('dls:plugin:download', ['slug' => 'acme-plugin', '--extract' => true]));
        $this->assertFileExists($this->pluginsRoot.'/AcmePlugin/README.md');
    }

    private function fakeDownload(string $root, string $readme): void
    {
        $zipPath = $this->dir.'/'.$root.'.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString($root.'/README.md', $readme);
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
