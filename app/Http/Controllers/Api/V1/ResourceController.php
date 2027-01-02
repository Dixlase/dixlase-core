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

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Plugin\ApiResourceProviderInterface;
use App\DTO\Api\ApiResourceDTO;
use App\Http\Resources\Api\ContentCollection;
use App\Http\Resources\Api\ContentResource;
use App\Services\Api\ApiResourceRegistry;
use App\Support\Api\ApiErrorResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * GET /api/v1/resources[/{type}[/{slug}]] — the site's content, read
 * through every ApiResourceProviderInterface an active plugin registers.
 *
 * Core only aggregates: the providers own their content and queries. Only
 * published content is served; drafts and previews are not part of this
 * surface. See docs/development/api-reference/versioning.md Section 2 and
 * docs/development/api-reference/resources.md.
 */
final class ResourceController
{
    public const DEFAULT_PER_PAGE = 20;

    public const MAX_PER_PAGE = 100;

    public function __construct(
        private readonly ApiResourceRegistry $registry,
    ) {}

    /**
     * The content types on the site.
     */
    public function types(Request $request): JsonResponse
    {
        $data = [];

        foreach ($this->registry->all() as $type => $providers) {
            $conflict = count($providers) > 1;
            $provider = $providers[0];

            $data[] = [
                'type' => $type,
                'label' => $conflict ? null : $provider->getResourceLabel(),
                'source' => $conflict ? null : $provider->getPluginSlug(),
                'filters' => $conflict ? (object) [] : (object) $provider->getAvailableFilters(),
                'conflict' => $conflict ? $this->registry->conflictingSources($type) : null,
            ];
        }

        return response()->json([
            'data' => $data,
            'meta' => ApiErrorResponse::meta(),
            'links' => ['self' => $request->fullUrl()],
        ]);
    }

    /**
     * A page of one type's published content.
     */
    public function index(Request $request, string $type): ContentCollection|JsonResponse
    {
        $provider = $this->registry->provider($type);

        if ($provider === null) {
            return $this->unservable($type);
        }

        $filterKeys = array_keys($provider->getAvailableFilters());
        $rules = [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];

        foreach ($filterKeys as $key) {
            if (! isset($rules[$key])) {
                $rules[$key] = ['sometimes', 'string', 'max:255'];
            }
        }

        $validated = $request->validate($rules);
        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? self::DEFAULT_PER_PAGE);
        $filters = array_intersect_key($validated, array_flip($filterKeys));

        $collection = $provider->listResources($page, $perPage, $filters);

        $items = array_values(array_filter(
            $collection->items,
            fn (ApiResourceDTO $item): bool => $this->isServable($item, $provider),
        ));

        $paginator = new LengthAwarePaginator(
            $items,
            $collection->total,
            $collection->perPage,
            $collection->page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return new ContentCollection($paginator);
    }

    /**
     * One published resource of a type, by slug.
     */
    public function show(string $type, string $slug): ContentResource|JsonResponse
    {
        $provider = $this->registry->provider($type);

        if ($provider === null) {
            return $this->unservable($type);
        }

        $resource = $provider->findBySlug($slug);

        if ($resource === null || ! $this->isServable($resource, $provider)) {
            return ApiErrorResponse::make(
                code: 'not_found',
                status: 404,
                message: 'The requested resource was not found.',
            );
        }

        return new ContentResource($resource);
    }

    /**
     * The answer for a type no single provider serves.
     */
    private function unservable(string $type): JsonResponse
    {
        $sources = $this->registry->conflictingSources($type);

        if ($sources !== []) {
            return ApiErrorResponse::make(
                code: 'resource_type_conflict',
                status: 409,
                message: 'Several extensions provide this resource type, so none of them is served.',
                details: ['type' => $type, 'sources' => $sources],
            );
        }

        return ApiErrorResponse::make(
            code: 'not_found',
            status: 404,
            message: 'The requested resource type was not found.',
            details: ['type' => $type],
        );
    }

    /**
     * Whether a resource a provider returned may be served here, which
     * is only when it is published.
     */
    private function isServable(ApiResourceDTO $resource, ApiResourceProviderInterface $provider): bool
    {
        if ($resource->status === 'published') {
            return true;
        }

        Log::warning('ResourceController: a provider returned a resource that is not served', [
            'source' => $provider->getPluginSlug(),
            'type' => $provider->getResourceType(),
            'status' => $resource->status,
        ]);

        return false;
    }
}
