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

use App\Enums\MemberRole;
use App\Http\Middleware\EnsurePluginAdminAccess;
use App\Models\Member;
use App\Models\RolePermissionOverride;
use App\Services\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * A role override saved for a declared key reaches the routes below it
 * (#1565).
 *
 * The role settings screen saves an override under the key a plugin's
 * config/admin/roles.php declares (`things.settings`). A route beneath it
 * (`things.settings.update`) used to be judged under its own longer name:
 * the defaults still applied, because the nested walker answers for a
 * longer key with the leaf's roles, but the override was looked up under
 * the longer key and never found.
 *
 * The fixture is a real roles.php under a throwaway plugins directory, so
 * the nested walk that reads it from disk is what runs.
 */
class PluginRoleOverrideKeyTest extends TestCase
{
    use RefreshDatabase;

    private const FIXTURE = 'FixtureOverrideKeyPlugin';

    private string $pluginsRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pluginsRoot = storage_path('framework/testing/plugins-'.uniqid());
        File::ensureDirectoryExists($this->pluginsRoot.'/'.self::FIXTURE.'/config/admin');
        File::put($this->pluginsRoot.'/'.self::FIXTURE.'/config/admin/roles.php', <<<'PHP'
            <?php

            use App\Enums\MemberRole;

            return [
                'permissions' => [
                    'things' => [
                        'children' => [
                            'settings' => [
                                'access_roles' => MemberRole::EDITOR->value,
                                'view_roles' => MemberRole::EDITOR->value,
                            ],
                            'trash' => [
                                'access_roles' => MemberRole::EDITOR->value,
                                'view_roles' => MemberRole::EDITOR->value,
                                'children' => [
                                    'empty' => [
                                        'access_roles' => MemberRole::ADMIN->value,
                                        'view_roles' => MemberRole::ADMIN->value,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ];
            PHP);

        config(['plugins.plugins_directory' => $this->pluginsRoot]);
        Cache::flush();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->pluginsRoot);

        parent::tearDown();
    }

    private function override(string $menuKey, MemberRole $access): void
    {
        RolePermissionOverride::create([
            'source_type' => RolePermissionOverride::SOURCE_PLUGIN,
            'source_id' => self::FIXTURE,
            'menu_key' => $menuKey,
            'access_roles' => $access->value,
            'view_roles' => $access->value,
        ]);
        Cache::flush();
    }

    private function passesGate(string $routeName, string $method): bool
    {
        $request = Request::create('/admin/whatever', $method);
        $route = (new Route([$method], '/admin/whatever', []))->name($routeName);
        $request->setRouteResolver(fn () => $route);

        try {
            (new EnsurePluginAdminAccess())->handle($request, fn () => response('ok'), self::FIXTURE);

            return true;
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());

            return false;
        }
    }

    public function test_the_declared_key_answers_for_a_longer_route_name(): void
    {
        $this->assertSame('things.settings', PermissionRegistry::resolvePluginDefinitionKey(self::FIXTURE, 'things.settings.update'));
        $this->assertSame('things.settings', PermissionRegistry::resolvePluginDefinitionKey(self::FIXTURE, 'things.settings'));
        $this->assertSame('things.trash', PermissionRegistry::resolvePluginDefinitionKey(self::FIXTURE, 'things.trash'));
        $this->assertSame('things.trash.empty', PermissionRegistry::resolvePluginDefinitionKey(self::FIXTURE, 'things.trash.empty'));
        $this->assertNull(PermissionRegistry::resolvePluginDefinitionKey(self::FIXTURE, 'things.trash.missing'));
        $this->assertNull(PermissionRegistry::resolvePluginDefinitionKey(self::FIXTURE, 'other.settings'));
    }

    public function test_defaults_still_apply_to_a_longer_route_name(): void
    {
        Auth::login(Member::factory()->create(['role' => MemberRole::EDITOR]));

        $this->assertTrue($this->passesGate('fixture::admin.things.settings.update', 'POST'));
        $this->assertFalse($this->passesGate('fixture::admin.things.trash.empty', 'POST'));
    }

    public function test_a_tightening_override_reaches_the_write_route(): void
    {
        $this->override('things.settings', MemberRole::ADMIN);
        Auth::login(Member::factory()->create(['role' => MemberRole::EDITOR]));

        $this->assertFalse(
            $this->passesGate('fixture::admin.things.settings.update', 'POST'),
            'An override that raises things.settings to ADMIN must refuse an editor on things.settings.update.'
        );
        $this->assertFalse($this->passesGate('fixture::admin.things.settings', 'GET'));
    }

    public function test_a_widening_override_reaches_the_write_route(): void
    {
        $this->override('things.settings', MemberRole::CONTRIBUTOR);
        Auth::login(Member::factory()->create(['role' => MemberRole::CONTRIBUTOR]));

        $this->assertTrue($this->passesGate('fixture::admin.things.settings.update', 'POST'));
    }

    public function test_an_override_on_a_child_stays_on_the_child(): void
    {
        $this->override('things.trash.empty', MemberRole::EDITOR);
        Auth::login(Member::factory()->create(['role' => MemberRole::EDITOR]));

        $this->assertTrue($this->passesGate('fixture::admin.things.trash.empty', 'POST'));
        $this->assertTrue($this->passesGate('fixture::admin.things.trash', 'GET'));
    }

    public function test_an_override_on_the_parent_does_not_reach_a_declared_child(): void
    {
        $this->override('things.trash', MemberRole::CONTRIBUTOR);
        Auth::login(Member::factory()->create(['role' => MemberRole::CONTRIBUTOR]));

        $this->assertTrue($this->passesGate('fixture::admin.things.trash', 'GET'));
        $this->assertFalse($this->passesGate('fixture::admin.things.trash.empty', 'POST'));
    }
}
