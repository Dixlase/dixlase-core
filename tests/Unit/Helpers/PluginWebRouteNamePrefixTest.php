<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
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

declare(strict_types=1);

namespace Tests\Unit\Helpers;

use App\Contracts\I18n\LocaleUrlRouting;
use App\Helpers\PluginHelper;
use App\Models\Plugin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The plugin web routes can be mounted twice without colliding (#1154).
 *
 * A site with locale URL routing mounts them once at the paths the plugins
 * declare and once under `{locale}`, both from the same route files. Without
 * a name prefix on one of the two, every name is registered twice, which
 * Laravel allows while serving and refuses at `route:cache` time -- so the
 * site cannot cache its routes at all.
 */
class PluginWebRouteNamePrefixTest extends TestCase
{
    // getEnabledPlugins() reads the plugins table.
    use RefreshDatabase;

    private const ROUTE_NAME = 'dls-test-plugin.ping';

    private const ROUTE_URI = 'dls-test-plugin/ping';

    private string $pluginsDir;

    protected function setUp(): void
    {
        parent::setUp();

        // Never the real plugins/ directory: a throwaway root under
        // storage/framework/testing, which the config already allows.
        $this->pluginsDir = 'storage/framework/testing/plugins-'.uniqid();
        config([
            'plugins.plugins_directory' => $this->pluginsDir,
            'app.installed' => true,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(base_path($this->pluginsDir));

        parent::tearDown();
    }

    // =========================================================
    // Which prefix core asks for
    // =========================================================

    public function test_no_prefix_when_nothing_implements_locale_url_routing(): void
    {
        $this->assertNull(PluginHelper::localeLessWebRouteNamePrefix());
    }

    public function test_no_prefix_when_the_locale_router_is_off(): void
    {
        $this->bindLocaleUrlRouting(false);

        $this->assertNull(PluginHelper::localeLessWebRouteNamePrefix());
    }

    public function test_a_prefix_once_the_locale_router_is_on(): void
    {
        $this->bindLocaleUrlRouting(true);

        $this->assertSame(
            PluginHelper::LOCALE_LESS_ROUTE_NAME_PREFIX,
            PluginHelper::localeLessWebRouteNamePrefix(),
        );
    }

    // =========================================================
    // What the prefix does to the mount
    // =========================================================

    public function test_without_a_prefix_the_routes_keep_the_names_they_declare(): void
    {
        $this->installPluginWithAWebRoute();

        PluginHelper::loadEnabledWebRoutes();

        $route = $this->routeNamed(self::ROUTE_NAME);

        $this->assertNotNull($route, 'The plugin web route was not mounted at all.');
        $this->assertSame(self::ROUTE_URI, $route->uri());
    }

    public function test_a_prefix_moves_the_name_and_leaves_the_uri_alone(): void
    {
        $this->installPluginWithAWebRoute();

        PluginHelper::loadEnabledWebRoutes(PluginHelper::LOCALE_LESS_ROUTE_NAME_PREFIX);

        $prefixed = $this->routeNamed(PluginHelper::LOCALE_LESS_ROUTE_NAME_PREFIX.self::ROUTE_NAME);

        $this->assertNotNull($prefixed);
        $this->assertSame(
            self::ROUTE_URI,
            $prefixed->uri(),
            'The prefix is for the name only; the URL must not move.',
        );
        $this->assertNull(
            $this->routeNamed(self::ROUTE_NAME),
            'The declared name must be free for the locale-prefixed mount.',
        );
    }

    /**
     * The regression this issue is about: both mounts present, as on a site
     * with locale URL routing, and no name registered twice.
     */
    public function test_both_mounts_coexist_without_a_collision(): void
    {
        $this->installPluginWithAWebRoute();

        // Core's locale-less mount, as routes/front.php makes it.
        PluginHelper::loadEnabledWebRoutes(PluginHelper::LOCALE_LESS_ROUTE_NAME_PREFIX);

        // The locale router's mount, as its ServiceProvider makes it.
        Route::prefix('{locale}')->group(function () {
            PluginHelper::loadEnabledWebRoutes();
        });

        $names = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if ($route->getName() !== null) {
                $names[] = $route->getName();
            }
        }

        $this->assertSame(
            array_unique($names),
            $names,
            'A name registered twice is what makes route:cache fail.',
        );

        // route() keeps resolving to the locale URL, as it did before.
        $this->assertSame(
            '{locale}/'.self::ROUTE_URI,
            $this->routeNamed(self::ROUTE_NAME)?->uri(),
        );

        // and the locale-less URL still matches.
        $this->assertSame(
            self::ROUTE_URI,
            $this->routeNamed(PluginHelper::LOCALE_LESS_ROUTE_NAME_PREFIX.self::ROUTE_NAME)?->uri(),
        );
    }

    // =========================================================
    // Helpers
    // =========================================================

    /**
     * The name lookup is built when a route is added, and these routes are
     * named fluently a moment later, so it has to be rebuilt before a name
     * can be resolved.
     */
    private function routeNamed(string $name): ?\Illuminate\Routing\Route
    {
        $routes = Route::getRoutes();
        $routes->refreshNameLookups();

        return $routes->getByName($name);
    }

    private function bindLocaleUrlRouting(bool $enabled): void
    {
        $this->app->singleton(LocaleUrlRouting::class, fn () => new class($enabled) implements LocaleUrlRouting
        {
            public function __construct(private bool $enabled) {}

            public function isEnabled(): bool
            {
                return $this->enabled;
            }
        });
    }

    private function installPluginWithAWebRoute(): void
    {
        $directory = 'DlsTestPlugin';
        $path = base_path($this->pluginsDir.'/'.$directory.'/routes');

        File::ensureDirectoryExists($path);
        File::put($path.'/web.php', <<<'PHP'
            <?php

            use Illuminate\Support\Facades\Route;

            Route::get('dls-test-plugin/ping', fn () => 'pong')
                ->name('dls-test-plugin.ping');
            PHP);

        Plugin::create([
            'name' => 'Dls Test Plugin',
            'directory' => $directory,
            'slug' => 'dls-test-plugin',
            'namespace' => 'Plugins\\DlsTestPlugin',
            'version' => '1.0.0',
            'installed_at' => now(),
            'enabled_at' => now(),
        ]);
    }
}
