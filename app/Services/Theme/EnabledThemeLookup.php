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

declare(strict_types=1);

namespace App\Services\Theme;

use App\Contracts\Site\SiteContextInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Reads which theme is enabled, per site.
 *
 * theme_settings holds one enabled_theme_id row per site, so the key alone
 * does not identify a row. Every reader goes through here and says which of
 * the two questions it asks: the theme of the current site, or the themes in
 * use on any site.
 *
 * @internal For Core use only. Extensions use ThemeRepositoryInterface.
 */
class EnabledThemeLookup
{
    private const KEY = 'enabled_theme_id';

    public function __construct(
        private readonly SiteContextInterface $siteContext,
    ) {}

    /**
     * The theme enabled on the current site, or null when none is set.
     */
    public function currentId(): ?int
    {
        $query = DB::table('theme_settings')->where('key', self::KEY);

        try {
            $query->where('site_id', $this->siteContext->currentSiteId());
        } catch (RuntimeException) {
            // No current site: the sites table is missing or not seeded yet.
            // This runs while the providers boot, so it must not throw. The
            // lowest site_id is the primary site's row.
            $query->orderBy('site_id');
        }

        return (int) $query->value('value') ?: null;
    }

    /**
     * The themes enabled on any site, each listed once.
     *
     * For work that is not about one site: refusing to remove a theme in use,
     * or linking the assets of every theme in use.
     *
     * @return list<int>
     */
    public function idsOnAnySite(): array
    {
        return DB::table('theme_settings')
            ->where('key', self::KEY)
            ->orderBy('site_id')
            ->pluck('value')
            ->map(static fn ($id): int => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
