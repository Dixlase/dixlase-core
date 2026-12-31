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

namespace Tests\Unit\Middleware;

use App\Enums\MemberRole;
use App\Http\Middleware\CheckInstallationReady;
use App\Models\Member;
use App\Support\Install\InstalledMarker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * A web request never writes the environment file or APP_KEY of a site
 * that has been installed.
 *
 * The middleware still creates the file and a key for a site that has never
 * been installed. Once a site is installed — by its flag, or by a database
 * that already holds a completed install after the file was lost — a
 * missing file or key is refused instead, so a new key cannot silently make
 * sessions and encrypted settings unreadable.
 *
 * The environment file is a throwaway under storage/framework/testing with
 * its own name, so no test here can touch a real `.env`.
 */
class CheckInstallationReadyEnvironmentFileTest extends TestCase
{
    use RefreshDatabase;

    private const ENV_FILE = 'env-under-test';

    private string $dir = '';

    /** @var array{env: string|false, env_array_set: bool, env_array: ?string, server_set: bool, server: ?string} */
    private array $installedSnapshot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installedSnapshot = [
            'env' => getenv('INSTALLED'),
            'env_array_set' => array_key_exists('INSTALLED', $_ENV),
            'env_array' => array_key_exists('INSTALLED', $_ENV) ? (string) $_ENV['INSTALLED'] : null,
            'server_set' => array_key_exists('INSTALLED', $_SERVER),
            'server' => array_key_exists('INSTALLED', $_SERVER) ? (string) $_SERVER['INSTALLED'] : null,
        ];

        $this->dir = storage_path('framework/testing/env-file-'.uniqid());
        mkdir($this->dir, 0777, true);
        $this->app->useEnvironmentPath($this->dir);
        $this->app->loadEnvironmentFrom(self::ENV_FILE);
    }

    protected function tearDown(): void
    {
        $file = $this->dir.'/'.self::ENV_FILE;
        if (is_file($file)) {
            unlink($file);
        }
        if (is_dir($this->dir)) {
            rmdir($this->dir);
        }

        $this->restoreInstalled();

        parent::tearDown();
    }

    private function restoreInstalled(): void
    {
        $s = $this->installedSnapshot;
        $s['env'] === false ? putenv('INSTALLED') : putenv('INSTALLED='.$s['env']);
        if ($s['env_array_set']) {
            $_ENV['INSTALLED'] = $s['env_array'];
        } else {
            unset($_ENV['INSTALLED']);
        }
        if ($s['server_set']) {
            $_SERVER['INSTALLED'] = $s['server'];
        } else {
            unset($_SERVER['INSTALLED']);
        }
    }

    private function setInstalled(bool $installed): void
    {
        $value = $installed ? 'true' : 'false';
        putenv('INSTALLED='.$value);
        $_ENV['INSTALLED'] = $value;
        $_SERVER['INSTALLED'] = $value;
    }

    private function envFile(): string
    {
        return $this->dir.'/'.self::ENV_FILE;
    }

    private function handleRequest(string $path = '/'): \Symfony\Component\HttpFoundation\Response
    {
        $request = Request::create($path);
        $request->setLaravelSession($this->app['session']->driver());

        return (new CheckInstallationReady())->handle($request, fn () => response('passed'));
    }

    public function test_an_installed_site_without_a_key_is_refused_and_nothing_is_written(): void
    {
        $this->setInstalled(true);
        config(['app.key' => '']);

        try {
            $this->handleRequest();
            $this->fail('An installed site without a key must be refused.');
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
        }

        $this->assertFileDoesNotExist($this->envFile());
    }

    public function test_an_installed_site_with_an_empty_key_line_is_not_rewritten(): void
    {
        $this->setInstalled(true);
        config(['app.key' => '']);
        file_put_contents($this->envFile(), "APP_NAME=Dixlase\nAPP_KEY=\n");

        try {
            $this->handleRequest();
            $this->fail('An installed site without a key must be refused.');
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
        }

        $this->assertSame("APP_NAME=Dixlase\nAPP_KEY=\n", file_get_contents($this->envFile()));
    }

    public function test_an_installed_site_whose_key_comes_from_the_environment_passes_without_a_file(): void
    {
        $this->setInstalled(true);
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $response = $this->handleRequest();

        $this->assertSame('passed', $response->getContent());
        $this->assertFileDoesNotExist($this->envFile());
    }

    public function test_a_lost_file_on_a_database_that_holds_an_install_is_refused(): void
    {
        // The flag went with the file, but the database still shows a
        // completed install: every migration ran, an administrator exists and
        // the site has a name.
        Member::factory()->create(['role' => MemberRole::SUPER_ADMIN]);
        DB::table('site_settings')->insert(['site_id' => 1, 'name' => 'site_name', 'value' => 'Dixlase']);
        $this->setInstalled(false);
        config(['app.key' => '']);

        try {
            $this->handleRequest();
            $this->fail('A lost environment file on an installed database must be refused.');
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
        }

        $this->assertFileDoesNotExist($this->envFile());
    }

    public function test_a_marked_site_whose_database_is_out_of_reach_is_refused(): void
    {
        // .env went with the flag, and the recreated defaults do not reach
        // the database (the empty test database stands in for that): only
        // the marker remembers the install.
        InstalledMarker::mark();
        $this->setInstalled(false);
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        try {
            $this->handleRequest('/install');
            $this->fail('A site recorded as installed must not open the wizard.');
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
            $this->assertSame(__('http/middleware/check_installation_ready.installed_site_without_env'), $e->getMessage());
        }

        $this->assertFileDoesNotExist($this->envFile());
    }

    public function test_a_marked_site_without_a_key_is_refused_and_nothing_is_written(): void
    {
        InstalledMarker::mark();
        $this->setInstalled(false);
        config(['app.key' => '']);

        try {
            $this->handleRequest();
            $this->fail('A site recorded as installed must not generate a key.');
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
        }

        $this->assertFileDoesNotExist($this->envFile());
    }

    public function test_without_the_marker_a_site_that_was_never_installed_is_set_up(): void
    {
        $this->setInstalled(false);
        config(['app.key' => '']);

        $this->handleRequest('/install');

        $this->assertFileExists($this->envFile());
        $this->assertMatchesRegularExpression('/^APP_KEY=base64:.+$/m', (string) file_get_contents($this->envFile()));
    }

    public function test_an_installed_site_records_the_marker(): void
    {
        $this->setInstalled(true);
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        file_put_contents($this->envFile(), 'APP_KEY=base64:'.base64_encode(random_bytes(32))."\nINSTALLED=true\n");
        $this->assertFalse(InstalledMarker::exists());

        $this->handleRequest();

        $this->assertTrue(InstalledMarker::exists());
    }
}
