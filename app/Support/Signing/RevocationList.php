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

namespace App\Support\Signing;

use App\Support\PinnedRootKeys;

/**
 * The signed list of withdrawn signing keys (#1369).
 *
 *     {
 *       "type": "dixlase-key-revocations", "version": 1,
 *       "serial": 3, "issued_at": "...",
 *       "revoked": [{"key_id": "...", "revoked_at": "...", "reason": "..."}],
 *       "root_key_id": "...", "signature": "base64:..."
 *     }
 *
 * The serial only goes up; core refuses a list older than the one it has,
 * so replaying an old list cannot take a revocation back. Pinned signing
 * keys can be revoked this way. Root keys cannot: withdrawing one takes a
 * core release.
 */
final class RevocationList
{
    public const TYPE = 'dixlase-key-revocations';

    public const VERSION = 1;

    /**
     * @param  list<string>  $revokedKeyIds
     * @param  array<string, mixed>  $document
     */
    private function __construct(
        public readonly int $serial,
        public readonly ?string $issuedAt,
        public readonly array $revokedKeyIds,
        public readonly string $rootKeyId,
        private readonly array $document,
    ) {}

    /**
     * Read a list, or null when it is not one this core understands.
     * Reading proves nothing: call verifies() before trusting it.
     */
    public static function fromArray(mixed $document): ?self
    {
        if (! is_array($document)
            || ($document['type'] ?? null) !== self::TYPE
            || ($document['version'] ?? null) !== self::VERSION
            || ! is_int($document['serial'] ?? null) || $document['serial'] < 1
            || ! is_array($document['revoked'] ?? null) || ! array_is_list($document['revoked'])
            || ! is_string($document['root_key_id'] ?? null)
            || ! is_string($document['signature'] ?? null)) {
            return null;
        }

        $keyIds = [];
        foreach ($document['revoked'] as $entry) {
            if (! is_array($entry) || ! is_string($entry['key_id'] ?? null) || $entry['key_id'] === '') {
                return null;
            }
            $keyIds[] = $entry['key_id'];
        }

        $issuedAt = $document['issued_at'] ?? null;

        return new self(
            serial: $document['serial'],
            issuedAt: is_string($issuedAt) ? $issuedAt : null,
            revokedKeyIds: $keyIds,
            rootKeyId: $document['root_key_id'],
            document: $document,
        );
    }

    /**
     * Whether a pinned root signed this list.
     */
    public function verifies(): bool
    {
        $rootKey = PinnedRootKeys::get($this->rootKeyId);
        if ($rootKey === null) {
            return false;
        }

        $signed = $this->document;
        unset($signed['signature']);

        return Ed25519::verifies($signed, $this->document['signature'], $rootKey);
    }

    public function revokes(string $keyId): bool
    {
        return in_array($keyId, $this->revokedKeyIds, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->document;
    }
}
