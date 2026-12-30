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
 * dls:theme:download (#1428). The extract into a new themes/ directory is
 * the shared code dls:plugin:download already runs; these tests stop
 * before anything is written under themes/, which tests must not touch.
 */
class ThemeDownloadCommandTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/theme-download-'.uniqid());
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_it_downloads_a_theme_not_a_plugin(): void
    {
        $this->fakeDownload(['package' => 'SomeTheme'], 'SomeTheme', '1.2.0', 7);

        $this->assertSame(0, Artisan::call('dls:theme:download', ['slug' => 'some-theme', '--to' => '1.2.0', '--source' => '7']));
        $this->assertStringContainsString("Downloading theme 'some-theme'", Artisan::output());
    }

    public function test_extract_never_replaces_an_existing_theme_directory(): void
    {
        $existing = base_path('themes/DixlaseOnePage/theme.json');
        $before = md5_file($existing);
        $this->fakeDownload(['package' => 'DixlaseOnePage'], 'DixlaseOnePage');

        $this->assertSame(1, Artisan::call('dls:theme:download', ['slug' => 'dixlase-onepage', '--extract' => true]));
        $this->assertStringContainsString('dls:theme:update', Artisan::output());
        $this->assertSame($before, md5_file($existing));
    }

    public function test_extract_refuses_an_archive_without_theme_json(): void
    {
        $this->fakeDownload(null, 'NotATheme');

        $this->assertSame(1, Artisan::call('dls:theme:download', ['slug' => 'not-a-theme', '--extract' => true]));
        $this->assertStringContainsString('does not contain a theme.json', Artisan::output());
    }

    /**
     * @param  array<string, string>|null  $manifest  theme.json, or null for none
     */
    private function fakeDownload(?array $manifest, string $root, ?string $version = null, ?int $sourceId = null): void
    {
        $zipPath = $this->dir.'/'.$root.'.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString($root.'/README.md', 'readme');
        if ($manifest !== null) {
            $zip->addFromString($root.'/theme.json', (string) json_encode($manifest));
        }
        $zip->close();

        $source = new ExtensionSource(['name' => 'Test source']);
        $manager = Mockery::mock(ExtensionSourceManager::class);
        $manager->shouldReceive('downloadWithSource')
            ->once()
            ->with(Mockery::type('string'), 'theme', $version, $sourceId)
            ->andReturn(['path' => $zipPath, 'source' => $source, 'slug' => 'x', 'extension_type' => 'theme']);
        $manager->shouldNotReceive('resolveSourceLinkage');
        $this->app->instance(ExtensionSourceManager::class, $manager);
    }
}
