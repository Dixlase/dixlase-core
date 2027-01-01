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
use App\Support\ExtensionArchive;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use Tests\TestCase;
use ZipArchive;

/**
 * An extension ZIP is checked against config('plugins.archive_limits') before
 * it is extracted: a small archive that expands to gigabytes would otherwise
 * fill the disk during extraction. Media ZIPs already had such a check; the
 * extension paths did not.
 */
class ExtensionArchiveLimitsTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/extension-archive-limits-'.uniqid());
        File::ensureDirectoryExists($this->root);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function zip(array $entries): ZipArchive
    {
        $path = $this->root.'/'.uniqid('upload-', true).'.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE);
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        $zip->open($path);

        return $zip;
    }

    /**
     * @param  array<string, int>  $limits
     */
    private function limits(array $limits): void
    {
        config(['plugins.archive_limits' => $limits + [
            'max_uncompressed_bytes' => 10 * 1024 * 1024,
            'max_entries' => 100,
            'max_compression_ratio' => 100,
        ]]);
    }

    public function test_an_ordinary_archive_is_within_the_limits(): void
    {
        $this->limits([]);
        $zip = $this->zip(['Acme/plugin.json' => '{"package":"Acme"}', 'Acme/app/Foo.php' => '<?php // '.bin2hex(random_bytes(64))]);

        $this->assertNull(ExtensionArchive::limitViolation($zip, $zip->filename));
    }

    public function test_the_shipped_defaults_accept_an_ordinary_archive(): void
    {
        $zip = $this->zip(['Acme/plugin.json' => '{"package":"Acme"}', 'Acme/README.md' => bin2hex(random_bytes(2048))]);

        $this->assertNull(ExtensionArchive::limitViolation($zip, $zip->filename));
    }

    public function test_too_many_entries_are_refused(): void
    {
        $this->limits(['max_entries' => 2]);
        $zip = $this->zip(['Acme/a' => '1', 'Acme/b' => '2', 'Acme/c' => '3']);

        $violation = ExtensionArchive::limitViolation($zip, $zip->filename);

        $this->assertSame('archive_too_many_entries', $violation['code'] ?? null);
        $this->assertSame(['count' => 3, 'max' => 2], $violation['params']);
    }

    public function test_an_archive_that_expands_past_the_size_limit_is_refused(): void
    {
        $this->limits(['max_uncompressed_bytes' => 1024 * 1024, 'max_compression_ratio' => 1_000_000]);
        $zip = $this->zip(['Acme/big.bin' => random_bytes(600 * 1024), 'Acme/big2.bin' => random_bytes(600 * 1024)]);

        $this->assertSame('archive_too_large', ExtensionArchive::limitViolation($zip, $zip->filename)['code'] ?? null);
    }

    public function test_a_highly_compressed_archive_is_refused(): void
    {
        $this->limits(['max_compression_ratio' => 100]);
        // A megabyte of one byte compresses to about a kilobyte.
        $zip = $this->zip(['Acme/bomb.txt' => str_repeat('a', 1024 * 1024)]);

        $violation = ExtensionArchive::limitViolation($zip, $zip->filename);

        $this->assertSame('archive_ratio_too_high', $violation['code'] ?? null);
        $this->assertGreaterThan(100, $violation['params']['ratio']);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function messageKeys(): array
    {
        return [
            'too large' => ['archive_too_large'],
            'too many entries' => ['archive_too_many_entries'],
            'ratio' => ['archive_ratio_too_high'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('messageKeys')]
    public function test_every_code_has_a_message_for_plugins_and_themes(string $code): void
    {
        foreach (['en', 'ja'] as $locale) {
            foreach (['plugins', 'themes'] as $kind) {
                $key = "admin/settings/{$kind}/add.messages.{$code}";
                $this->assertTrue(trans()->hasForLocale($key, $locale), "Missing {$locale} message {$key}");
            }
        }
    }

    /**
     * The admin upload paths extract into the real plugins/ and themes/, so
     * they are not run here; instead this pins that each checks the limits
     * before it extracts.
     *
     * @return array<string, array{0: class-string, 1: string}>
     */
    public static function uploadPaths(): array
    {
        return [
            'plugin upload' => [AdminPluginsSettingsController::class, 'extractAndPlacePlugin'],
            'theme upload' => [AdminThemesSettingsController::class, 'extractAndPlaceTheme'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('uploadPaths')]
    public function test_the_upload_paths_check_the_limits_before_extracting(string $class, string $method): void
    {
        $reflection = (new ReflectionClass($class))->getMethod($method);
        $lines = file((string) $reflection->getFileName()) ?: [];
        $body = implode('', array_slice($lines, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        $check = strpos($body, 'ExtensionArchive::limitViolation(');
        $extract = strpos($body, 'ExtensionArchive::extractSingleRoot(');

        $this->assertNotFalse($check, "{$class}::{$method}() must check the archive limits.");
        $this->assertNotFalse($extract);
        $this->assertLessThan($extract, $check, "{$class}::{$method}() must check the limits before it extracts.");
    }
}
