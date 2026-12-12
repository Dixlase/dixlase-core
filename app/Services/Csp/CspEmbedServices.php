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

namespace App\Services\Csp;

use App\Models\SecuritySetting;

/**
 * @api
 *
 * Embed services with a switch each on the CSP settings screen (#1206).
 *
 * Bound per request: it remembers which services the page being rendered
 * embeds, and CspBuilder adds the hosts of those that are switched on
 * once the page is rendered. The services are defined in
 * config/csp/embeds.php.
 */
class CspEmbedServices
{
    /** @var array<string, true> */
    protected array $used = [];

    /**
     * Every service, keyed by name
     *
     * @return array<string, array{setting: string, default: bool, scope: string, markers: array<int, string>, directives: array<string, array<int, string>>}>
     */
    public function services(): array
    {
        return config('csp.embed_services', []);
    }

    /**
     * Whether the operator has switched the service on
     */
    public function isEnabled(string $service): bool
    {
        $definition = $this->services()[$service] ?? null;
        if ($definition === null) {
            return false;
        }

        try {
            $value = SecuritySetting::get($definition['setting'], $definition['default']);
        } catch (\Throwable) {
            // Before installation the settings table may not exist yet
            $value = $definition['default'];
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Forget what an earlier request embedded. The binding is per request,
     * but a worker that serves several requests in one container (tests,
     * a queue, a long-lived server) may hand back the same instance.
     */
    public function reset(): void
    {
        $this->used = [];
    }

    /**
     * Record that the page being rendered embeds the service
     */
    public function markUsed(string $service): void
    {
        if (isset($this->services()[$service])) {
            $this->used[$service] = true;
        }
    }

    /**
     * Mark every service whose embed marker appears in the page's HTML
     */
    public function detectIn(string $html): void
    {
        if ($html === '') {
            return;
        }

        foreach ($this->services() as $service => $definition) {
            if (isset($this->used[$service])) {
                continue;
            }
            foreach ($definition['markers'] ?? [] as $marker) {
                if ($marker !== '' && stripos($html, $marker) !== false) {
                    $this->used[$service] = true;
                    break;
                }
            }
        }
    }

    /**
     * Whether the page being rendered embeds the service
     */
    public function isUsed(string $service): bool
    {
        return isset($this->used[$service]);
    }

    /**
     * The services whose hosts belong in this response: switched on, and
     * either site-wide or embedded by this page
     *
     * @return array<int, string>
     */
    public function activeServices(): array
    {
        $active = [];
        foreach ($this->services() as $service => $definition) {
            $sitewide = ($definition['scope'] ?? 'page') === 'site';
            if (($sitewide || $this->isUsed($service)) && $this->isEnabled($service)) {
                $active[] = $service;
            }
        }

        return $active;
    }

    /**
     * Directives of the active services, directive => hosts
     *
     * @return array<string, array<int, string>>
     */
    public function directives(): array
    {
        $directives = [];
        foreach ($this->activeServices() as $service) {
            foreach ($this->services()[$service]['directives'] ?? [] as $directive => $hosts) {
                foreach ((array) $hosts as $host) {
                    $directives[$directive][] = $host;
                }
            }
        }

        return $directives;
    }
}
