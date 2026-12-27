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

namespace App\Services\Plugin;

use App\Models\AuthorityRevocationList;
use App\Support\Signing\RevocationList;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The signed list of withdrawn signing keys, as this install last accepted
 * it (#1369).
 *
 * refresh() fetches the list from the key-publishing service and stores it
 * only when a pinned root signed it and its serial is higher than the one
 * already held. Lookups read the stored list and verify it again, so a
 * changed row is ignored rather than believed. An install that cannot reach
 * the service keeps using the last list it accepted.
 */
class KeyRevocationService
{
    public const REFRESH_STORED = 'stored';

    public const REFRESH_UNCHANGED = 'unchanged';

    public const REFRESH_REFUSED = 'refused';

    public const REFRESH_UNAVAILABLE = 'unavailable';

    private ?RevocationList $current = null;

    private bool $loaded = false;

    /**
     * Whether the list in force withdraws $keyId.
     */
    public function isRevoked(string $keyId): bool
    {
        return $this->current()?->revokes($keyId) ?? false;
    }

    /**
     * The list in force: the stored list with the highest serial that a
     * pinned root signed, or null when there is none.
     */
    public function current(): ?RevocationList
    {
        if (! $this->loaded) {
            $this->current = $this->load();
            $this->loaded = true;
        }

        return $this->current;
    }

    /**
     * When the list in force was fetched, or null when there is none.
     */
    public function fetchedAt(): ?Carbon
    {
        $serial = $this->current()?->serial;
        if ($serial === null) {
            return null;
        }

        try {
            return AuthorityRevocationList::where('serial', $serial)->first()?->fetched_at;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Fetch the list and store it when it is signed and newer.
     *
     * @return self::REFRESH_*
     */
    public function refresh(): string
    {
        $url = rtrim((string) config('dixlase-authority.url'), '/').'/api/v1/authority/revocations';

        try {
            $response = Http::timeout((int) config('dixlase-authority.fetch_timeout_seconds', 5))
                ->withOptions(['verify' => (bool) config('dixlase-authority.verify_ssl', true)])
                ->get($url);
        } catch (Throwable $e) {
            Log::warning('KeyRevocationService: fetch failed', ['url' => $url, 'error' => $e->getMessage()]);

            return self::REFRESH_UNAVAILABLE;
        }

        if (! $response->ok()) {
            Log::info('KeyRevocationService: no revocation list served', ['url' => $url, 'status' => $response->status()]);

            return self::REFRESH_UNAVAILABLE;
        }

        $list = RevocationList::fromArray($response->json());
        if ($list === null || ! $list->verifies()) {
            Log::warning('KeyRevocationService: the revocation list is malformed or not signed by a pinned root key; ignored', ['url' => $url]);

            return self::REFRESH_REFUSED;
        }

        $held = $this->current();
        if ($held !== null && $list->serial < $held->serial) {
            Log::warning('KeyRevocationService: the service returned an older revocation list than the one in force; ignored', [
                'held' => $held->serial,
                'returned' => $list->serial,
            ]);

            return self::REFRESH_REFUSED;
        }

        try {
            if ($held !== null && $list->serial === $held->serial) {
                AuthorityRevocationList::where('serial', $list->serial)->update(['fetched_at' => now()]);

                return self::REFRESH_UNCHANGED;
            }

            AuthorityRevocationList::create([
                'serial' => $list->serial,
                'document' => (string) json_encode($list->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'fetched_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('KeyRevocationService: could not store the revocation list', ['error' => $e->getMessage()]);

            return self::REFRESH_UNAVAILABLE;
        }

        $this->current = $list;
        $this->loaded = true;

        return self::REFRESH_STORED;
    }

    private function load(): ?RevocationList
    {
        try {
            $rows = AuthorityRevocationList::orderByDesc('serial')->limit(10)->get();
        } catch (Throwable) {
            // The table is missing until the migration has run; that is "no list".
            return null;
        }

        foreach ($rows as $row) {
            $list = RevocationList::fromArray(json_decode($row->document, true));
            if ($list !== null && $list->serial === $row->serial && $list->verifies()) {
                return $list;
            }

            Log::warning('KeyRevocationService: a stored revocation list does not verify; skipped', ['serial' => $row->serial]);
        }

        return null;
    }
}
