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

namespace Tests\Feature\Security;

use App\Http\Middleware\ApplySessionConfig;
use App\Http\Middleware\CheckInstallationReady;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Routing\Route;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Core #676: every state-changing route verifies CSRF, or is listed here with
 * the reason it does not have to.
 *
 * When this fails for a new route, put the route in the `web` group. Add it
 * to EXEMPT_ROUTES only when a forged request from a visitor's browser gains
 * nothing: the route reads no session and no cookie to decide who is asking.
 */
class CsrfRouteInventoryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * "METHODS uri" => why no CSRF verification is needed.
     */
    private const EXEMPT_ROUTES = [
        'POST csp-report' => 'Browsers post violation reports on their own and cannot attach a token. The route has no session, only writes a log line, and is throttled.',
        'POST system/fpm-cache-reset' => 'Called by the core updater from the command line, without a session. The controller requires a secret token in a request header, which a cross-site form cannot send.',
        'PUT storage/{path}' => 'Registered by Laravel for the private disk (`serve` in config/filesystems.php). Every request needs a signed upload URL; core issues none.',
    ];

    /**
     * Paths the middleware itself skips (preventRequestForgery in bootstrap/app.php).
     * A pattern added there must be reviewed here as well.
     */
    private const EXCEPTED_PATHS = ['csp-report', 'system/fpm-cache-reset'];

    protected function setUp(): void
    {
        parent::setUp();

        // The middleware groups reach the router only once the HTTP kernel is
        // resolved; the test application boots the console kernel.
        $this->app->make(HttpKernel::class);

        // The first would redirect to the installer before a route is
        // reached, the second would swap the session the test has set up.
        $this->withoutMiddleware([CheckInstallationReady::class, ApplySessionConfig::class]);
    }

    public function test_every_state_changing_route_verifies_csrf_or_is_exempt_for_a_reason(): void
    {
        $unverified = [];
        $verified = [];

        foreach (RouteFacade::getRoutes() as $route) {
            if (! $this->changesState($route)) {
                continue;
            }
            if ($this->verifiesCsrf($route)) {
                $verified[] = $route->getName();
            } else {
                $unverified[] = $this->key($route);
            }
        }

        // An empty walk would pass as well: the install, admin and front
        // routes have to be in it.
        foreach (['install.finalize', 'admin.logout', 'admin.profile.password.update', 'locale.switch'] as $name) {
            $this->assertContains($name, $verified);
        }

        sort($unverified);
        $exempt = array_keys(self::EXEMPT_ROUTES);
        sort($exempt);

        $this->assertSame($exempt, $unverified, 'A state-changing route without CSRF verification must be in EXEMPT_ROUTES with a reason, and an entry whose route is gone or now verified must be removed.');
    }

    public function test_an_exempt_route_has_no_session_to_ride_on(): void
    {
        foreach (RouteFacade::getRoutes() as $route) {
            if (! $this->changesState($route) || ! isset(self::EXEMPT_ROUTES[$this->key($route)])) {
                continue;
            }

            $this->assertNotSame('', trim(self::EXEMPT_ROUTES[$this->key($route)]));
            $this->assertFalse($this->hasMiddleware($this->middlewareOf($route), StartSession::class), $this->key($route));
        }
    }

    public function test_the_middleware_skips_only_the_reviewed_paths_and_no_other_origin(): void
    {
        $middleware = $this->app->make(PreventRequestForgery::class);

        $this->assertEqualsCanonicalizing(self::EXCEPTED_PATHS, $middleware->getExcludedPaths());

        // Either switch would accept requests that carry no valid token.
        foreach (['allowSameSite', 'originOnly'] as $switch) {
            $this->assertFalse((new \ReflectionProperty(PreventRequestForgery::class, $switch))->getValue(), $switch);
        }
    }

    /**
     * The groups an extension's API routes use verify no CSRF token, which is
     * safe only while they have no session: the API key comes in a header.
     */
    public function test_the_groups_without_csrf_verification_have_no_session(): void
    {
        $router = $this->app->make('router');

        foreach (array_keys($router->getMiddlewareGroups()) as $group) {
            $middleware = $router->resolveMiddleware([$group]);

            $this->assertSame(
                $this->hasMiddleware($middleware, StartSession::class),
                $this->hasMiddleware($middleware, PreventRequestForgery::class),
                "The '{$group}' group must have both a session and CSRF verification, or neither."
            );
        }
    }

    /**
     * CORS stays closed: with HandleCors, Laravel's default would let every
     * origin read `api/*`. See the note in bootstrap/app.php.
     */
    public function test_no_route_answers_cross_origin_requests(): void
    {
        $this->assertFalse($this->hasMiddleware($this->app->make(HttpKernel::class)->getGlobalMiddleware(), HandleCors::class));

        foreach (RouteFacade::getRoutes() as $route) {
            $this->assertFalse($this->hasMiddleware($this->middlewareOf($route), HandleCors::class), $this->key($route));
        }

        $this->withHeaders(['Origin' => 'https://attacker.example'])
            ->get('/api/v1/health')
            ->assertOk()
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    /**
     * The walk above looks at the wiring; this sends real requests. The
     * middleware lets everything through in unit tests, so it is told
     * otherwise here.
     */
    #[DataProvider('forgedRequests')]
    public function test_a_forged_request_is_refused(array $headers): void
    {
        $this->verifyCsrfInThisTest();

        $this->withHeaders($headers)->post('/locale/switch', ['locale' => 'ja'])->assertStatus(419);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function forgedRequests(): array
    {
        return [
            'no token' => [[]],
            'wrong token' => [['X-CSRF-TOKEN' => 'forged']],
            'another site' => [['Sec-Fetch-Site' => 'cross-site', 'Origin' => 'https://attacker.example']],
            'another subdomain' => [['Sec-Fetch-Site' => 'same-site']],
        ];
    }

    public function test_a_request_with_the_session_s_token_passes(): void
    {
        $this->verifyCsrfInThisTest();

        $this->withSession(['_token' => 'the-token'])
            ->from('/came-from')
            ->post('/locale/switch', ['locale' => 'ja', '_token' => 'the-token'])
            ->assertRedirectContains('/came-from');
    }

    private function verifyCsrfInThisTest(): void
    {
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app->make('encrypter')) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    private function changesState(Route $route): bool
    {
        return array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']) !== [];
    }

    private function key(Route $route): string
    {
        return implode('|', array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS'])).' '.$route->uri();
    }

    private function verifiesCsrf(Route $route): bool
    {
        return $this->hasMiddleware($this->middlewareOf($route), PreventRequestForgery::class)
            && ! Str::is($this->app->make(PreventRequestForgery::class)->getExcludedPaths(), $route->uri());
    }

    /**
     * @return array<int, mixed>
     */
    private function middlewareOf(Route $route): array
    {
        return $this->app->make('router')->gatherRouteMiddleware($route);
    }

    /**
     * @param  array<int, mixed>  $middleware
     */
    private function hasMiddleware(array $middleware, string $class): bool
    {
        foreach ($middleware as $entry) {
            if (is_string($entry) && is_a(Str::before($entry, ':'), $class, true)) {
                return true;
            }
        }

        return false;
    }
}
