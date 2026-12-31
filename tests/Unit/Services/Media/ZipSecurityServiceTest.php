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

namespace Tests\Unit\Services\Media;

use App\Services\Media\ZipSecurityService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

/**
 * A ZIP that carries an executable or a script is refused; a hidden file is
 * only reported (Dixlase/dixlase-core#1505).
 */
class ZipSecurityServiceTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/zip-security-'.uniqid());
        mkdir($this->dir, 0755, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);

        parent::tearDown();
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function makeZip(array $entries): string
    {
        $path = $this->dir.'/'.uniqid().'.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE);
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return $path;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function forbiddenEntries(): array
    {
        return [
            'php script' => ['images/shell.php'],
            'windows executable' => ['setup.exe'],
            'javascript' => ['nested/dir/app.js'],
            'htaccess' => ['.htaccess'],
            'upper-case extension' => ['RUN.BAT'],
        ];
    }

    #[DataProvider('forbiddenEntries')]
    public function test_zip_with_forbidden_extension_is_refused(string $entry): void
    {
        $path = $this->makeZip(['photo.jpg' => 'jpeg', $entry => 'payload']);

        $result = (new ZipSecurityService())->check($path);

        $this->assertFalse($result->isValid());
        $this->assertContains('forbidden_extension', array_column($result->getErrors(), 'code'));
    }

    public function test_zip_with_only_hidden_files_is_accepted_with_a_notice(): void
    {
        $path = $this->makeZip([
            'photo.jpg' => 'jpeg',
            '.DS_Store' => 'meta',
            '__MACOSX/._photo.jpg' => 'meta',
        ]);

        $result = (new ZipSecurityService())->check($path);

        $this->assertTrue($result->isValid());
        $this->assertContains('hidden_file', array_column($result->getWarnings(), 'code'));
    }

    public function test_plain_zip_is_accepted(): void
    {
        $path = $this->makeZip(['photo.jpg' => 'jpeg', 'docs/readme.txt' => 'text']);

        $result = (new ZipSecurityService())->check($path);

        $this->assertTrue($result->isValid());
        $this->assertSame([], $result->getWarnings());
    }
}
