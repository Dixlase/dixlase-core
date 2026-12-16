<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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

namespace Tests\Feature\Front;

use App\Contracts\Front\FrontRegionRegistry;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Extensions contribute views to a named front region, and a theme renders the
 * region without naming them (#782).
 */
class FrontRegionTest extends TestCase
{
    private string $views;

    protected function setUp(): void
    {
        parent::setUp();

        // Contributed views live in a throwaway directory under their own
        // namespace, like an extension's.
        $this->views = base_path('storage/framework/testing/front-region-'.uniqid());
        File::ensureDirectoryExists($this->views);
        View::addNamespace('region-test', $this->views);

        $this->writeView('alpha', '<a data-from="alpha">{{ $region }}|{{ $placement ?? "none" }}|{{ $label ?? "" }}</a>');
        $this->writeView('beta', '<b data-from="beta"></b>');
        $this->writeView('gamma', '<i data-from="gamma"></i>');
        $this->writeView('broken', '{{ throw new \RuntimeException("broken contribution") }}');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->views);
        parent::tearDown();
    }

    public function test_the_registry_is_one_shared_instance(): void
    {
        $this->assertSame($this->app->make(FrontRegionRegistry::class), $this->app->make(FrontRegionRegistry::class));
    }

    public function test_renders_contributions_by_priority_then_by_registration_order(): void
    {
        $regions = $this->regions();
        $regions->add('header.actions', 'region-test::beta');
        $regions->add('header.actions', 'region-test::gamma', priority: 50);
        $regions->add('header.actions', 'region-test::alpha');

        $this->assertSame(['gamma', 'beta', 'alpha'], $this->contributors($regions->render('header.actions')));
    }

    public function test_passes_the_region_the_placement_and_data_to_the_view(): void
    {
        $regions = $this->regions();
        $regions->add(FrontRegionRegistry::HEADER_ACTIONS, 'region-test::alpha', data: ['label' => 'own']);

        $this->assertStringContainsString('header.actions|mobile|own', $regions->render('header.actions', 'mobile'));
        $this->assertStringContainsString('header.actions|none|given', $regions->render('header.actions', data: ['label' => 'given']));
    }

    public function test_a_region_nobody_answers_renders_nothing(): void
    {
        $this->assertFalse($this->regions()->has('header.actions'));
        $this->assertSame('', $this->regions()->render('header.actions'));
        $this->assertSame('', trim(Blade::render('<x-front-region name="header.actions" class="ml-4" />')));
    }

    public function test_a_failing_or_missing_view_is_skipped_and_logged(): void
    {
        $log = Log::spy();
        $regions = $this->regions();
        $regions->add('header.actions', 'region-test::broken');
        $regions->add('header.actions', 'region-test::missing');
        $regions->add('header.actions', 'region-test::beta');

        $this->assertSame(['beta'], $this->contributors($regions->render('header.actions')));
        $log->shouldHaveReceived('warning')->twice();
    }

    public function test_rejects_a_malformed_region_name(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->regions()->add('Header Actions', 'region-test::beta');
    }

    public function test_the_component_wraps_contributions_only_when_given_attributes(): void
    {
        $this->regions()->add('header.actions', 'region-test::alpha');

        $wrapped = Blade::render('<x-front-region name="header.actions" placement="desktop" class="flex ml-4" />');
        $this->assertMatchesRegularExpression('#^<div class="flex ml-4"><a data-from="alpha">header.actions\|desktop\|</a></div>$#', trim($wrapped));

        $bare = Blade::render('<x-front-region name="header.actions" />');
        $this->assertSame('<a data-from="alpha">header.actions|none|</a>', trim($bare));
    }

    private function regions(): FrontRegionRegistry
    {
        return $this->app->make(FrontRegionRegistry::class);
    }

    private function writeView(string $name, string $contents): void
    {
        File::put($this->views.'/'.$name.'.blade.php', $contents);
    }

    /**
     * @return list<string>
     */
    private function contributors(string $html): array
    {
        preg_match_all('/data-from="([a-z]+)"/', $html, $matches);

        return $matches[1];
    }
}
