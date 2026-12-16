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

namespace App\Services\Front;

use App\Contracts\Front\FrontRegionRegistry;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use InvalidArgumentException;

/**
 * The container's FrontRegionRegistry: an in-memory list of contributions per region,
 * filled by extensions during boot and read by `<x-front-region>` while a front page
 * renders.
 */
class FrontRegions implements FrontRegionRegistry
{
    private const REGION_PATTERN = '/^[a-z0-9]+(?:[.-][a-z0-9]+)*$/';

    /**
     * @var array<string, list<array{view: string, priority: int, data: array<string, mixed>, order: int}>>
     */
    private array $contributions = [];

    private int $added = 0;

    public function add(string $region, string $view, int $priority = self::DEFAULT_PRIORITY, array $data = []): void
    {
        if (preg_match(self::REGION_PATTERN, $region) !== 1) {
            throw new InvalidArgumentException("Malformed front region name: {$region}");
        }

        $this->contributions[$region][] = [
            'view' => $view,
            'priority' => $priority,
            'data' => $data,
            'order' => $this->added++,
        ];
    }

    public function has(string $region): bool
    {
        return ($this->contributions[$region] ?? []) !== [];
    }

    public function render(string $region, ?string $placement = null, array $data = []): string
    {
        $html = '';

        foreach ($this->sorted($region) as $contribution) {
            if (! View::exists($contribution['view'])) {
                Log::warning('Front region contribution skipped: view not found', [
                    'region' => $region,
                    'view' => $contribution['view'],
                ]);

                continue;
            }

            try {
                $html .= View::make($contribution['view'], array_merge(
                    $contribution['data'],
                    $data,
                    ['region' => $region, 'placement' => $placement],
                ))->render();
            } catch (\Throwable $e) {
                // One extension's broken view must not take the theme's header
                // down with it.
                Log::warning('Front region contribution skipped: view failed to render', [
                    'region' => $region,
                    'view' => $contribution['view'],
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $html;
    }

    /**
     * @return list<array{view: string, priority: int, data: array<string, mixed>, order: int}>
     */
    private function sorted(string $region): array
    {
        $contributions = $this->contributions[$region] ?? [];

        usort($contributions, static fn (array $a, array $b): int => [$a['priority'], $a['order']] <=> [$b['priority'], $b['order']]);

        return $contributions;
    }
}
