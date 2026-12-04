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

namespace Tests\Unit\Helpers;

use App\Helpers\AdminHelper;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Tests\TestCase;

/**
 * The navigation-item helpers the sidebar uses for `route_params` and
 * `permission_key` (#1172).
 */
class AdminHelperNavigationTest extends TestCase
{
    private function requestFor(string $uri, string $path): Request
    {
        $route = new Route(['GET'], $uri, fn () => null);
        $route->name('admin.things.index');

        $request = Request::create($path);
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }

    public function test_the_permission_key_is_derived_unless_the_item_names_one(): void
    {
        $this->assertSame('section.child', AdminHelper::navigationPermissionKey([], 'section.child'));
        $this->assertSame('section.child', AdminHelper::navigationPermissionKey(['permission_key' => ''], 'section.child'));
        $this->assertSame('things', AdminHelper::navigationPermissionKey(['permission_key' => 'things'], 'news'));
    }

    public function test_route_params_are_read_only_when_they_are_an_array(): void
    {
        $this->assertSame([], AdminHelper::navigationRouteParams([]));
        $this->assertSame([], AdminHelper::navigationRouteParams(['route_params' => 'news']));
        $this->assertSame(['thing' => 'news'], AdminHelper::navigationRouteParams(['route_params' => ['thing' => 'news']]));
    }

    public function test_an_item_without_params_matches_on_the_route_name_alone(): void
    {
        $request = $this->requestFor('admin/things/{thing}', '/admin/things/news');

        $this->assertTrue(AdminHelper::isCurrentNavigationItem(['route' => 'admin.things.index'], 'admin.things.index', $request));
        $this->assertFalse(AdminHelper::isCurrentNavigationItem(['route' => 'admin.other'], 'admin.things.index', $request));
        $this->assertFalse(AdminHelper::isCurrentNavigationItem(['text' => 'no route'], 'admin.things.index', $request));
        $this->assertFalse(AdminHelper::isCurrentNavigationItem(['route' => 'admin.things.index'], null, $request));
    }

    public function test_items_sharing_a_route_are_told_apart_by_their_params(): void
    {
        $request = $this->requestFor('admin/things/{thing}', '/admin/things/news');

        $news = ['route' => 'admin.things.index', 'route_params' => ['thing' => 'news']];
        $works = ['route' => 'admin.things.index', 'route_params' => ['thing' => 'works']];

        $this->assertTrue(AdminHelper::isCurrentNavigationItem($news, 'admin.things.index', $request));
        $this->assertFalse(AdminHelper::isCurrentNavigationItem($works, 'admin.things.index', $request));
    }

    public function test_params_are_compared_with_the_url_even_after_a_model_is_bound(): void
    {
        $request = $this->requestFor('admin/things/{thing}', '/admin/things/news');

        // A binding by column (`{thing:key}`) leaves a model whose route key
        // is its id, not the URL segment.
        $model = new class extends \Illuminate\Database\Eloquent\Model
        {
            protected $attributes = ['id' => 7, 'key' => 'news'];
        };
        $request->route()->setParameter('thing', $model);

        $this->assertTrue(AdminHelper::isCurrentNavigationItem(
            ['route' => 'admin.things.index', 'route_params' => ['thing' => 'news']],
            'admin.things.index',
            $request,
        ));
    }

    public function test_a_param_the_route_does_not_have_never_matches(): void
    {
        $request = $this->requestFor('admin/things/{thing}', '/admin/things/news');

        $this->assertFalse(AdminHelper::isCurrentNavigationItem(
            ['route' => 'admin.things.index', 'route_params' => ['other' => 'news']],
            'admin.things.index',
            $request,
        ));
        $this->assertFalse(AdminHelper::isCurrentNavigationItem(
            ['route' => 'admin.things.index', 'route_params' => ['news']],
            'admin.things.index',
            $request,
        ));
    }
}
