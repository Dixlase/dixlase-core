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

namespace Tests\Unit\Support\Process;

use App\Support\Process\PhpBinary;
use Tests\TestCase;

/**
 * Core starts composer through an interpreter it resolves itself. Using
 * PHP_BINARY instead is only correct under CLI: on PHP-FPM it is the FPM
 * binary, which ignores the script it is handed, prints its usage on stdout
 * and exits 64 — the reason every `composer dump-autoload` fired from a web
 * request was a silent no-op there.
 */
class PhpBinaryTest extends TestCase
{
    private string $workDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        // The space is deliberate: Laravel Herd lives in "Application Support".
        $this->workDir = storage_path('framework/testing/php binary-'.uniqid());
        mkdir($this->workDir, 0775, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->workDir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->workDir);

        parent::tearDown();
    }

    public function test_it_resolves_an_executable_interpreter(): void
    {
        $php = PhpBinary::cli();

        $this->assertNotNull($php, 'No CLI interpreter was found on this machine.');
        $this->assertFileExists($php);
        $this->assertTrue(is_executable($php), "{$php} is not executable.");
    }

    public function test_the_resolved_binary_is_not_an_fpm_or_cgi_sapi(): void
    {
        $name = basename((string) PhpBinary::cli());

        $this->assertStringNotContainsString('fpm', $name);
        $this->assertStringNotContainsString('cgi', $name);
    }

    public function test_it_actually_runs_a_script(): void
    {
        $php = (string) PhpBinary::cli();

        $output = [];
        $exitCode = 1;
        exec(escapeshellarg($php).' -r '.escapeshellarg('echo PHP_SAPI;').' 2>&1', $output, $exitCode);

        $this->assertSame(0, $exitCode, 'The resolved interpreter did not run a script: '.implode("\n", $output));
        $this->assertSame('cli', trim(implode('', $output)));
    }

    public function test_the_versioned_cli_beside_a_versioned_fpm_binary_is_preferred(): void
    {
        // Laravel Herd: php84-fpm, php84 and php in one directory.
        $this->writeExecutables('php84-fpm', 'php84', 'php');

        $this->assertSame($this->workDir.'/php84', PhpBinary::beside($this->workDir.'/php84-fpm'));
    }

    public function test_plain_php_beside_the_fpm_binary_is_the_second_choice(): void
    {
        $this->writeExecutables('php84-fpm', 'php');

        $this->assertSame($this->workDir.'/php', PhpBinary::beside($this->workDir.'/php84-fpm'));
    }

    public function test_a_cgi_binary_resolves_to_the_cli_beside_it(): void
    {
        $this->writeExecutables('php-cgi', 'php');

        $this->assertSame($this->workDir.'/php', PhpBinary::beside($this->workDir.'/php-cgi'));
    }

    public function test_an_fpm_binary_without_a_cli_beside_it_resolves_to_nothing(): void
    {
        // The official php:*-fpm images (sbin/php-fpm) and Debian
        // (/usr/sbin/php-fpm8.3): the CLI is in another directory, so the
        // lookup has to carry on with PHP_BINDIR and PATH.
        $this->writeExecutables('php-fpm', 'php-fpm8.3');

        $this->assertNull(PhpBinary::beside($this->workDir.'/php-fpm'));
        $this->assertNull(PhpBinary::beside($this->workDir.'/php-fpm8.3'));
    }

    public function test_a_file_that_cannot_be_executed_is_not_used(): void
    {
        $this->writeExecutables('php84-fpm');
        file_put_contents($this->workDir.'/php84', '');
        chmod($this->workDir.'/php84', 0644);

        $this->assertNull(PhpBinary::beside($this->workDir.'/php84-fpm'));
    }

    public function test_an_unknown_running_binary_resolves_to_nothing(): void
    {
        // PHP_BINARY is an empty string when PHP cannot determine it.
        $this->assertNull(PhpBinary::beside(''));
    }

    public function test_the_lookup_beside_the_server_is_skipped_under_cli(): void
    {
        $this->assertNull(PhpBinary::besideServer());
        $this->assertSame(PHP_BINARY, PhpBinary::cli());
    }

    public function test_composer_runs_are_not_started_with_php_binary(): void
    {
        // PHP_SAPI is cli under PHPUnit, so PHP_BINARY happens to be right
        // here and no behavioural test can tell the two apart. Guard the
        // source instead: this is exactly the line that regressed.
        $code = $this->codeWithoutComments(app_path('Helpers/ComposerLocalHelper.php'));

        $this->assertStringNotContainsString(
            'PHP_BINARY',
            $code,
            'ComposerLocalHelper must resolve an interpreter through PhpBinary, not use PHP_BINARY.'
        );
        $this->assertStringContainsString('PhpBinary::cli()', $code);
    }

    private function writeExecutables(string ...$names): void
    {
        foreach ($names as $name) {
            file_put_contents($this->workDir.'/'.$name, "#!/bin/sh\n");
            chmod($this->workDir.'/'.$name, 0755);
        }
    }

    /**
     * The file's code with comments removed: the doc block explains why
     * PHP_BINARY is wrong here, and naming it there must not trip the check.
     */
    private function codeWithoutComments(string $path): string
    {
        $code = '';

        foreach (token_get_all((string) file_get_contents($path)) as $token) {
            if (! is_array($token)) {
                $code .= $token;

                continue;
            }

            if ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT) {
                continue;
            }

            $code .= $token[1];
        }

        return $code;
    }
}
