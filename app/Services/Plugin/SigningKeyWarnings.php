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

use App\Models\AuthorityPublicKey;
use App\Support\PinnedPublicKeys;
use App\Support\Signing\KeyCertificate;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Warnings about the signing-key trust chain that are not verification
 * failures, for the admin panel (#1389).
 *
 * - A certificate past its not_after date: a signature carries no trusted
 *   time, so the key stays trusted; the operator should still know.
 * - A revocation list that has not been fetched for STALE_AFTER_DAYS: the
 *   site has stopped hearing about withdrawn keys. Measured from the last
 *   successful fetch, not from the list's issued_at, so an old list that is
 *   still current is fine. No list at all (the service has published none)
 *   is not a warning.
 */
class SigningKeyWarnings
{
    public const STALE_AFTER_DAYS = 30;

    public const CERTIFICATE_EXPIRED = 'certificate_expired';

    public const REVOCATIONS_STALE = 'revocations_stale';

    public function __construct(
        protected KeyRevocationService $revocations,
    ) {}

    /**
     * @return list<array{type: string, key_id: ?string, date: string}>
     */
    public function all(): array
    {
        return array_merge($this->staleRevocations(), $this->expiredCertificates());
    }

    /**
     * @return list<array{type: string, key_id: ?string, date: string}>
     */
    public function staleRevocations(): array
    {
        $fetchedAt = $this->revocations->fetchedAt();
        if ($fetchedAt === null || $fetchedAt->gt(now()->subDays(self::STALE_AFTER_DAYS))) {
            return [];
        }

        return [[
            'type' => self::REVOCATIONS_STALE,
            'key_id' => null,
            'date' => $fetchedAt->toDateString(),
        ]];
    }

    /**
     * Cached keys whose certificate verifies and is past its not_after.
     * A pinned key is trusted without its certificate, and a revoked one is
     * not trusted at all, so neither is reported here.
     *
     * @return list<array{type: string, key_id: ?string, date: string}>
     */
    public function expiredCertificates(): array
    {
        try {
            $rows = AuthorityPublicKey::whereNotNull('certificate')->orderBy('key_id')->get();
        } catch (Throwable) {
            // The table or the column is missing until the migrations have run.
            return [];
        }

        $warnings = [];
        foreach ($rows as $row) {
            $keyId = (string) $row->key_id;
            if (PinnedPublicKeys::get($keyId) !== null || $this->revocations->isRevoked($keyId)) {
                continue;
            }

            $certificate = KeyCertificate::fromArray(json_decode((string) $row->certificate, true));
            if ($certificate === null
                || $certificate->publicKey !== $row->public_key
                || ! $certificate->verifiesFor($keyId)
                || ! $certificate->isPastNotAfter()
                || ! $certificate->notAfter instanceof CarbonImmutable) {
                continue;
            }

            $warnings[] = [
                'type' => self::CERTIFICATE_EXPIRED,
                'key_id' => $keyId,
                'date' => $certificate->notAfter->toDateString(),
            ];
        }

        return $warnings;
    }
}
