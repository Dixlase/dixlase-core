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

use App\DTO\Plugin\TrustedSigningKey;
use App\Support\PinnedPublicKeys;
use App\Support\Signing\KeyCertificate;
use Illuminate\Support\Facades\Log;

/**
 * Decides what core believes about a signing key_id (#1369), in this order:
 *
 *   1. revoked by the signed revocation list → nothing; verify nothing
 *   2. pinned in core → the pinned key, tier and label
 *   3. fetched with a certificate a pinned root signed → the certified key,
 *      tier and label
 *   4. fetched with nothing vouching for it → the key, no tier, no label
 *
 * Both the extension verifier and core's own integrity check ask here, so
 * the two cannot disagree about a key.
 */
class SigningKeyTrust
{
    public function __construct(
        protected AuthorityPublicKeyResolver $resolver,
        protected KeyRevocationService $revocations,
    ) {}

    public function resolve(string $keyId): TrustedSigningKey
    {
        if ($this->revocations->isRevoked($keyId)) {
            return new TrustedSigningKey($keyId, TrustedSigningKey::SOURCE_REVOKED);
        }

        $pinned = PinnedPublicKeys::get($keyId);
        if ($pinned !== null) {
            return new TrustedSigningKey(
                keyId: $keyId,
                source: TrustedSigningKey::SOURCE_PINNED,
                publicKey: $pinned,
                tier: PinnedPublicKeys::tier($keyId),
                label: PinnedPublicKeys::label($keyId),
            );
        }

        $record = $this->resolver->resolve($keyId);
        if ($record === null) {
            return new TrustedSigningKey($keyId, TrustedSigningKey::SOURCE_UNRESOLVED);
        }

        $certificate = $this->certificateFor($keyId, $record->public_key, $record->certificate ?? null);
        if ($certificate !== null) {
            return new TrustedSigningKey(
                keyId: $keyId,
                source: TrustedSigningKey::SOURCE_CERTIFIED,
                publicKey: $certificate->publicKey,
                tier: $certificate->tier,
                label: $certificate->label,
            );
        }

        return new TrustedSigningKey($keyId, TrustedSigningKey::SOURCE_FETCHED, publicKey: $record->public_key);
    }

    /**
     * The stored certificate for a key, when a pinned root signed it for
     * this key_id and this public key. Verified on every call: the stored
     * row is a cache, not a fact.
     */
    protected function certificateFor(string $keyId, string $publicKey, mixed $stored): ?KeyCertificate
    {
        if (! is_string($stored) || $stored === '') {
            return null;
        }

        $certificate = KeyCertificate::fromArray(json_decode($stored, true));
        if ($certificate === null || $certificate->publicKey !== $publicKey || ! $certificate->verifiesFor($keyId)) {
            return null;
        }

        if ($certificate->isPastNotAfter()) {
            Log::warning('SigningKeyTrust: the certificate of a signing key is past its not_after date', [
                'key_id' => $keyId,
                'not_after' => $certificate->notAfter?->toDateString(),
            ]);
        }

        return $certificate;
    }
}
