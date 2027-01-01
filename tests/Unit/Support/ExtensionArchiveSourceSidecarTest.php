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

namespace Tests\Unit\Support;

use App\Http\Controllers\Admin\Settings\AdminPluginsSettingsController;
use App\Http\Controllers\Admin\Settings\AdminThemesSettingsController;
use App\Services\Extension\ExtensionSourceSidecar;
use App\Support\ExtensionArchive;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use Tests\TestCase;
use ZipArchive;

/**
 * The source sidecar tells the install step which extension source an
 * extension came from. Only core writes it, after a download it performed;
 * one shipped inside an uploaded ZIP must not reach the extension directory,
 * or a plain upload would arrive linked to a source of the uploader's choice.
 */
class ExtensionArchiveSourceSidecarTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/extension-sidecar-'.uniqid());
        File::ensureDirectoryExists($this->root.'/plugins');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    private function extract(bool $withSidecar): string
    {
        $path = $this->root.'/'.uniqid('upload-', true).'.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('Acme/plugin.json', '{"package":"Acme"}');
        if ($withSidecar) {
            $zip->addFromString('Acme/'.ExtensionSourceSidecar::FILENAME, (string) json_encode([
                'source_id' => 99,
                'source_repo' => 'someone/else',
                'installation_method' => 'github',
                'installed_from_url' => 'https://example.invalid/acme.zip',
            ]));
        }
        $zip->close();
        $zip->open($path);

        $this->assertTrue(ExtensionArchive::extractSingleRoot($zip, 'Acme', $this->root.'/plugins'));
        $zip->close();

        return $this->root.'/plugins/Acme';
    }

    public function test_a_sidecar_shipped_in_the_archive_is_not_extracted(): void
    {
        $dir = $this->extract(true);

        $this->assertFileExists($dir.'/plugin.json');
        $this->assertFileDoesNotExist($dir.'/'.ExtensionSourceSidecar::FILENAME);
        $this->assertNull(app(ExtensionSourceSidecar::class)->read($dir));
    }

    public function test_a_download_still_links_its_source(): void
    {
        $dir = $this->extract(true);

        // What the download paths do once extraction returns
        app(ExtensionSourceSidecar::class)->write($dir, [
            'source_id' => 7,
            'source_repo' => 'Dixlase/acme',
            'installation_method' => 'github',
            'installed_from_url' => null,
        ]);

        $this->assertSame(7, app(ExtensionSourceSidecar::class)->read($dir)['source_id'] ?? null);
    }

    /**
     * Both admin paths extract through extractSingleRoot(), uploads and
     * downloads alike, and the download writes its sidecar afterwards.
     *
     * @return array<string, array{0: class-string, 1: string, 2: string}>
     */
    public static function controllers(): array
    {
        return [
            'plugins' => [AdminPluginsSettingsController::class, 'extractAndPlacePlugin', 'extractAndPlacePlugin($download'],
            'themes' => [AdminThemesSettingsController::class, 'extractAndPlaceTheme', 'extractAndPlaceTheme($download'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('controllers')]
    public function test_the_admin_paths_extract_through_the_shared_step_and_write_after_it(string $class, string $method, string $downloadCall): void
    {
        $source = (string) file_get_contents((string) (new ReflectionClass($class))->getFileName());
        $reflection = (new ReflectionClass($class))->getMethod($method);
        $lines = file((string) $reflection->getFileName()) ?: [];
        $body = implode('', array_slice($lines, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        $this->assertStringContainsString('ExtensionArchive::extractSingleRoot(', $body);

        $download = strpos($source, $downloadCall);
        $this->assertNotFalse($download);
        $write = strpos($source, 'ExtensionSourceSidecar::class)->write(', $download);
        $this->assertNotFalse($write, "{$class} must write the sidecar after its download is extracted.");
    }
}
