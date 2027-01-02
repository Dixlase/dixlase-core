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

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Contracts\Plugin\ApiResourceProviderInterface;
use App\Contracts\Repositories\ApiSettingRepositoryInterface;
use App\Contracts\Site\SiteContextInterface;
use App\DTO\Api\ApiResourceCollection;
use App\DTO\Api\ApiResourceDTO;
use App\Models\ApiKey;
use App\Services\Plugin\PluginServiceResolver;
use App\Services\Site\SiteContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * #1100: core serves the reserved /api/v1/resources routes from the
 * ApiResourceProviderInterface implementations active plugins register.
 */
class ResourcesTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $activePlugins = ['test-pages', 'test-news', 'test-other'];

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        config()->set('app.force_ssl', false);

        $isActive = fn (string $slug): bool => in_array($slug, $this->activePlugins, true);
        $this->app->singleton(SiteContextInterface::class, fn () => new class($isActive) extends SiteContext
        {
            /** @param  \Closure(string): bool  $isActive */
            public function __construct(private \Closure $isActive) {}

            public function isPluginActive(string $slug): bool
            {
                return ($this->isActive)($slug);
            }
        });

        app(ApiSettingRepositoryInterface::class)->set('api_enabled', true);
        RateLimiter::clear('api-auth-failure|127.0.0.1');

        $this->key = ApiKey::generate('Test', ApiKey::ENV_LIVE, [ApiKey::SCOPE_READ_CONTENT])['plain_key'];
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_the_index_lists_each_type_with_its_label_source_and_filters(): void
    {
        $this->provide(new FakeResourceProvider('test-pages', 'pages', 'Pages', ['section' => 'Section slug']));
        $this->provide(new FakeResourceProvider('test-news', 'news', 'News'));

        $this->withToken($this->key)->getJson('/api/v1/resources')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'news')
            ->assertJsonPath('data.1.type', 'pages')
            ->assertJsonPath('data.1.label', 'Pages')
            ->assertJsonPath('data.1.source', 'test-pages')
            ->assertJsonPath('data.1.filters.section', 'Section slug')
            ->assertJsonPath('data.1.conflict', null)
            ->assertJsonStructure(['meta' => ['site_id', 'timestamp'], 'links' => ['self']]);
    }

    public function test_the_list_route_pages_through_the_provider_in_the_unified_envelope(): void
    {
        $provider = new FakeResourceProvider('test-pages', 'pages', 'Pages', ['section' => 'Section slug'], total: 45);
        $this->provide($provider);

        $response = $this->withToken($this->key)->getJson('/api/v1/resources/pages?page=2&per_page=10&section=docs&other=x');

        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.slug', 'pages-11')
            ->assertJsonPath('data.0.type', 'page')
            ->assertJsonPath('meta.pagination.current_page', 2)
            ->assertJsonPath('meta.pagination.per_page', 10)
            ->assertJsonPath('meta.pagination.total', 45)
            ->assertJsonPath('meta.pagination.last_page', 5);

        $this->assertStringContainsString('page=3', (string) $response->json('links.next'));
        $this->assertStringContainsString('page=1', (string) $response->json('links.prev'));
        $this->assertSame([2, 10, ['section' => 'docs']], $provider->lastList);
    }

    public function test_the_list_route_refuses_a_page_size_above_the_maximum(): void
    {
        $this->provide(new FakeResourceProvider('test-pages', 'pages', 'Pages'));

        $this->withToken($this->key)->getJson('/api/v1/resources/pages?per_page=101')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'validation_failed');
    }

    public function test_the_show_route_answers_one_published_resource_by_slug(): void
    {
        $this->provide(new FakeResourceProvider('test-pages', 'pages', 'Pages'));

        $this->withToken($this->key)->getJson('/api/v1/resources/pages/about')
            ->assertOk()
            ->assertJsonPath('data.slug', 'about')
            ->assertJsonPath('data.source', 'test-pages')
            ->assertJsonStructure(['data' => ['id', 'type', 'title', 'content', 'fields', 'meta'], 'meta' => ['site_id', 'timestamp'], 'links' => ['self']]);
    }

    public function test_unpublished_content_is_not_served(): void
    {
        $this->provide(new FakeResourceProvider('test-pages', 'pages', 'Pages', total: 3, draftSlugs: ['pages-2', 'draft']));

        $this->withToken($this->key)->getJson('/api/v1/resources/pages/draft')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');

        $slugs = array_column($this->withToken($this->key)->getJson('/api/v1/resources/pages')->json('data'), 'slug');
        $this->assertSame(['pages-1', 'pages-3'], $slugs);
    }

    public function test_an_unknown_type_and_an_unknown_slug_answer_404_in_the_error_envelope(): void
    {
        $this->provide(new FakeResourceProvider('test-pages', 'pages', 'Pages'));

        $this->withToken($this->key)->getJson('/api/v1/resources/missing')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found')
            ->assertJsonPath('error.details.type', 'missing');

        $this->withToken($this->key)->getJson('/api/v1/resources/pages/nothing-here')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
    }

    public function test_a_type_claimed_twice_is_reported_instead_of_shadowed(): void
    {
        $this->provide(new FakeResourceProvider('test-pages', 'pages', 'Pages'));
        $this->provide(new FakeResourceProvider('test-other', 'pages', 'Other pages'));

        $this->withToken($this->key)->getJson('/api/v1/resources/pages')
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'resource_type_conflict')
            ->assertJsonPath('error.details.sources', ['test-pages', 'test-other']);

        $this->withToken($this->key)->getJson('/api/v1/resources/pages/about')->assertStatus(409);

        $this->withToken($this->key)->getJson('/api/v1/resources')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'pages')
            ->assertJsonPath('data.0.source', null)
            ->assertJsonPath('data.0.conflict', ['test-pages', 'test-other']);
    }

    public function test_a_provider_of_a_plugin_inactive_on_the_site_is_not_served(): void
    {
        $this->provide(new FakeResourceProvider('test-pages', 'pages', 'Pages'));
        $this->activePlugins = [];

        $this->withToken($this->key)->getJson('/api/v1/resources')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($this->key)->getJson('/api/v1/resources/pages')->assertNotFound();
    }

    public function test_the_routes_need_a_key_with_the_read_content_scope(): void
    {
        $this->provide(new FakeResourceProvider('test-pages', 'pages', 'Pages'));

        $this->getJson('/api/v1/resources')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'missing_credentials');

        $unscoped = ApiKey::generate('Unscoped', ApiKey::ENV_LIVE, [ApiKey::SCOPE_READ_EVENTS])['plain_key'];

        $this->withToken($unscoped)->getJson('/api/v1/resources/pages')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'insufficient_scope')
            ->assertJsonPath('error.details.required_scope', ApiKey::SCOPE_READ_CONTENT);
    }

    public function test_the_routes_are_closed_while_the_api_is_off(): void
    {
        app(ApiSettingRepositoryInterface::class)->set('api_enabled', false);

        $this->withToken($this->key)->getJson('/api/v1/resources')
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'api_disabled');
    }

    /**
     * Register a provider the way a plugin's ServiceProvider does.
     */
    private function provide(ApiResourceProviderInterface $provider): void
    {
        $abstract = 'test.resource-provider.'.$provider->getPluginSlug().'.'.$provider->getResourceType();

        $this->app->instance($abstract, $provider);
        $this->app->tag([$abstract], PluginServiceResolver::CAPABILITY_TAG);
    }
}

/**
 * A provider serving `$total` generated resources plus one named `about`.
 */
final class FakeResourceProvider implements ApiResourceProviderInterface
{
    /** @var array{0: int, 1: int, 2: array<string, mixed>}|null */
    public ?array $lastList = null;

    /**
     * @param  array<string, string>  $filters
     * @param  list<string>  $draftSlugs
     */
    public function __construct(
        private readonly string $plugin,
        private readonly string $type,
        private readonly string $label,
        private readonly array $filters = [],
        private readonly int $total = 3,
        private readonly array $draftSlugs = [],
    ) {}

    public function getPluginSlug(): string
    {
        return $this->plugin;
    }

    public function isCapabilityAvailable(): bool
    {
        return true;
    }

    public function getResourceType(): string
    {
        return $this->type;
    }

    public function getResourceLabel(): string
    {
        return $this->label;
    }

    public function listResources(int $page = 1, int $perPage = 20, array $filters = []): ApiResourceCollection
    {
        $this->lastList = [$page, $perPage, $filters];

        $items = [];
        $first = ($page - 1) * $perPage + 1;
        $last = min($this->total, $page * $perPage);

        for ($i = $first; $i <= $last; $i++) {
            $items[] = $this->resource($this->type.'-'.$i);
        }

        return new ApiResourceCollection($items, $this->total, $page, $perPage, (int) max(1, ceil($this->total / $perPage)));
    }

    public function findBySlug(string $slug): ?ApiResourceDTO
    {
        return in_array($slug, ['about', 'draft'], true) ? $this->resource($slug) : null;
    }

    public function findById(string $id): ?ApiResourceDTO
    {
        return null;
    }

    public function getAvailableFilters(): array
    {
        return $this->filters;
    }

    private function resource(string $slug): ApiResourceDTO
    {
        return new ApiResourceDTO(
            id: 'id-'.$slug,
            type: rtrim($this->type, 's'),
            slug: $slug,
            title: ucfirst($slug),
            content: '<p>'.$slug.'</p>',
            excerpt: null,
            metaDescription: null,
            status: in_array($slug, $this->draftSlugs, true) ? 'draft' : 'published',
            publishedAt: '2027-01-01T00:00:00+00:00',
            updatedAt: null,
            url: null,
            source: $this->plugin,
            contentFormat: ApiResourceDTO::CONTENT_FORMAT_HTML,
        );
    }
}
