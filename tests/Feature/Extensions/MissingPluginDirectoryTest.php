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

namespace Tests\Feature\Extensions;

use App\Contracts\Repositories\PluginRepositoryInterface;
use App\Services\Plugin\PluginBootFailures;
use App\Traits\PluginLoaderTrait;
use Illuminate\Support\ServiceProvider;
use Mockery;
use Tests\TestCase;

/**
 * An enabled plugin whose files are gone must not stop the application (#1572).
 *
 * The database still lists the plugin as enabled, so the loader went on to
 * ask the autoloader for its provider. The autoload map still named the
 * removed file, the failed include became an exception, and that happened
 * before GuardedPluginLoader could guard anything: every request and every
 * artisan command stopped, the ones an operator would use to recover
 * included.
 */
class MissingPluginDirectoryTest extends TestCase
{
    private const MISSING = 'ZzMissingPluginDirectory1572';

    private const BROKEN = 'ZzBrokenAutoload1572';

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->forgetInstance(PluginBootFailures::class);
        $this->app->singleton(PluginBootFailures::class);
    }

    public function test_an_enabled_plugin_without_a_directory_is_skipped_and_reported(): void
    {
        $this->assertDirectoryDoesNotExist(base_path('plugins/'.self::MISSING));

        $repository = Mockery::mock(PluginRepositoryInterface::class);
        $repository->shouldReceive('getEnabled')->andReturn(collect([
            (object) ['name' => self::MISSING, 'directory' => self::MISSING, 'slug' => 'zz-missing'],
        ]));
        $this->app->instance(PluginRepositoryInterface::class, $repository);

        $this->loader()->loadEnabledPlugins();

        $failure = $this->app->make(PluginBootFailures::class)->all()[self::MISSING] ?? null;
        $this->assertNotNull($failure, 'The missing plugin was not reported.');
        $this->assertSame('load', $failure['phase']);
        $this->assertStringContainsString('plugins/'.self::MISSING, $failure['message']);
    }

    public function test_a_provider_whose_autoloaded_file_is_gone_is_skipped_and_reported(): void
    {
        $provider = 'Plugins\\'.self::BROKEN.'\\App\\Providers\\'.self::BROKEN.'ServiceProvider';

        // Stands in for an autoload map that still names a removed file.
        $autoload = static function (string $class) use ($provider): void {
            if ($class === $provider) {
                include '/nonexistent/'.self::BROKEN.'/app/Providers/'.self::BROKEN.'ServiceProvider.php';
            }
        };
        spl_autoload_register($autoload);

        try {
            $resolved = $this->loader()->resolve(self::BROKEN);
        } finally {
            spl_autoload_unregister($autoload);
        }

        $this->assertNull($resolved);
        $failure = $this->app->make(PluginBootFailures::class)->all()[self::BROKEN] ?? null;
        $this->assertNotNull($failure, 'The failed autoload was not reported.');
        $this->assertSame('load', $failure['phase']);
        $this->assertSame($provider, $failure['provider']);
    }

    public function test_a_plugin_without_a_provider_class_still_resolves_to_nothing(): void
    {
        $this->assertNull($this->loader()->resolve('ZzNoProvider1572'));
        $this->assertFalse($this->app->make(PluginBootFailures::class)->any());
    }

    private function loader(): object
    {
        return new class($this->app) extends ServiceProvider
        {
            use PluginLoaderTrait;

            public function resolve(string $directory): ?string
            {
                return $this->resolvePluginServiceProvider($directory, $directory);
            }
        };
    }
}
