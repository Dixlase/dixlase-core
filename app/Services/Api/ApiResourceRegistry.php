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

namespace App\Services\Api;

use App\Contracts\Plugin\ApiResourceProviderInterface;
use App\Contracts\Site\SiteContextInterface;
use App\Services\Plugin\PluginServiceResolver;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The content types served at /api/v1/resources.
 *
 * Collects every ApiResourceProviderInterface that PluginServiceResolver
 * resolves, keeps those whose plugin is active on the current site, and
 * groups them by resource type. One provider per type is served. When two
 * or more claim the same type, the type is reported as a conflict instead
 * of letting one of them win silently (the same stance RouteSlugRegistry
 * takes on slugs).
 */
class ApiResourceRegistry
{
    /** @var array<string, list<ApiResourceProviderInterface>>|null */
    private ?array $byType = null;

    public function __construct(
        private readonly PluginServiceResolver $resolver,
        private readonly SiteContextInterface $siteContext,
    ) {}

    /**
     * Providers grouped by resource type, in resolution order.
     *
     * @return array<string, list<ApiResourceProviderInterface>>
     */
    public function all(): array
    {
        if ($this->byType !== null) {
            return $this->byType;
        }

        $byType = [];

        foreach ($this->resolver->resolveAll(ApiResourceProviderInterface::class) as $result) {
            $provider = $result->instance;

            if (! $result->isResolved() || ! $provider instanceof ApiResourceProviderInterface) {
                continue;
            }

            try {
                if (! $this->siteContext->isPluginActive($provider->getPluginSlug())) {
                    continue;
                }

                $byType[$provider->getResourceType()][] = $provider;
            } catch (Throwable $e) {
                Log::warning('ApiResourceRegistry: a resource provider could not be read', [
                    'provider' => $provider::class,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        foreach ($byType as $type => $providers) {
            if (count($providers) > 1) {
                Log::warning('ApiResourceRegistry: several providers claim one resource type', [
                    'type' => $type,
                    'sources' => $this->sources($providers),
                ]);
            }
        }

        ksort($byType);

        return $this->byType = $byType;
    }

    /**
     * The one provider serving a type, or null when none does.
     *
     * A type claimed by several providers has no single provider; check
     * conflictingSources() first.
     */
    public function provider(string $type): ?ApiResourceProviderInterface
    {
        $providers = $this->all()[$type] ?? [];

        return count($providers) === 1 ? $providers[0] : null;
    }

    /**
     * The plugin slugs claiming a type when more than one does, otherwise
     * an empty list.
     *
     * @return list<string>
     */
    public function conflictingSources(string $type): array
    {
        $providers = $this->all()[$type] ?? [];

        return count($providers) > 1 ? $this->sources($providers) : [];
    }

    /**
     * @param  list<ApiResourceProviderInterface>  $providers
     * @return list<string>
     */
    private function sources(array $providers): array
    {
        return array_map(
            static fn (ApiResourceProviderInterface $provider): string => $provider->getPluginSlug(),
            $providers,
        );
    }
}
