<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Unit\Scripts;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * scripts/check-vendor-lock.php tells the deploy whether vendor/ still owes
 * an install, so a run after a failed `composer install` retries it instead
 * of skipping Composer because the lock did not move (dixlase-core#1065).
 */
class CheckVendorLockScriptTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('framework/testing/check-vendor-lock-'.uniqid());
        File::ensureDirectoryExists($this->dir.'/vendor/composer');
        File::put($this->dir.'/vendor/autoload.php', "<?php\n");
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_it_passes_when_vendor_matches_the_lock(): void
    {
        $this->lock([$this->package('a/one', '1.0.0')], [$this->package('a/dev', '2.0.0')]);
        $this->installed([$this->package('a/one', '1.0.0'), $this->package('a/dev', '2.0.0')]);

        $this->assertSame(0, $this->runScript());
    }

    public function test_it_fails_when_a_package_is_still_at_the_old_version(): void
    {
        $this->lock([$this->package('symfony/http-foundation', 'v7.4.27')]);
        $this->installed([$this->package('symfony/http-foundation', 'v7.4.26')]);

        $this->assertSame(1, $this->runScript($output));
        $this->assertStringContainsString('symfony/http-foundation', $output);
    }

    public function test_the_same_version_from_another_commit_is_a_difference(): void
    {
        $this->lock([$this->package('dixlase/theme', 'dev-main', 'new')]);
        $this->installed([$this->package('dixlase/theme', 'dev-main', 'old')]);

        $this->assertSame(1, $this->runScript());
    }

    public function test_it_fails_when_a_locked_package_is_missing_or_one_is_left_over(): void
    {
        $this->lock([$this->package('a/one', '1.0.0')]);

        $this->installed([]);
        $this->assertSame(1, $this->runScript());

        $this->installed([$this->package('a/one', '1.0.0'), $this->package('a/gone', '1.0.0')]);
        $this->assertSame(1, $this->runScript());
    }

    public function test_no_dev_leaves_the_dev_packages_out(): void
    {
        $this->lock([$this->package('a/one', '1.0.0')], [$this->package('a/dev', '2.0.0')]);
        $this->installed([$this->package('a/one', '1.0.0')]);

        $this->assertSame(1, $this->runScript());
        $this->assertSame(0, $this->runScript($output, '--no-dev'));
    }

    public function test_it_fails_without_an_autoloader_or_installed_json(): void
    {
        $this->lock([$this->package('a/one', '1.0.0')]);
        $this->installed([$this->package('a/one', '1.0.0')]);

        File::delete($this->dir.'/vendor/composer/installed.json');
        $this->assertSame(1, $this->runScript());

        $this->installed([$this->package('a/one', '1.0.0')]);
        File::delete($this->dir.'/vendor/autoload.php');
        $this->assertSame(1, $this->runScript());
    }

    public function test_an_unreadable_lock_is_its_own_exit_code(): void
    {
        $this->assertSame(2, $this->runScript());
    }

    /**
     * @return array<string, mixed>
     */
    private function package(string $name, string $version, ?string $reference = null): array
    {
        $reference ??= sha1($name.$version);

        return [
            'name' => $name,
            'version' => $version,
            'source' => ['type' => 'git', 'url' => 'https://example.test/x.git', 'reference' => $reference],
            'dist' => ['type' => 'zip', 'url' => 'https://example.test/x.zip', 'reference' => $reference],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $packages
     * @param  array<int, array<string, mixed>>  $dev
     */
    private function lock(array $packages, array $dev = []): void
    {
        File::put($this->dir.'/composer.lock', (string) json_encode(['packages' => $packages, 'packages-dev' => $dev]));
    }

    /**
     * @param  array<int, array<string, mixed>>  $packages
     */
    private function installed(array $packages): void
    {
        File::put($this->dir.'/vendor/composer/installed.json', (string) json_encode([
            'packages' => $packages,
            'dev' => true,
            'dev-package-names' => [],
        ]));
    }

    /**
     * @param-out string $output
     */
    private function runScript(?string &$output = null, string $flag = ''): int
    {
        exec(
            escapeshellarg(PHP_BINARY).' '.escapeshellarg(base_path('scripts/check-vendor-lock.php'))
                .($flag !== '' ? ' '.escapeshellarg($flag) : '').' '.escapeshellarg($this->dir).' 2>&1',
            $lines,
            $code
        );
        $output = implode("\n", $lines);

        return $code;
    }
}
