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
use Carbon\CarbonImmutable;
use Throwable;

/**
 * A pinned root key's statement that a signing key may be trusted at a tier
 * (#1369). The key-publishing service hands it out next to the key; core
 * believes it only when a pinned root signed it.
 *
 *     {
 *       "type": "dixlase-key-certificate", "version": 1,
 *       "key_id": "...", "public_key": "base64:...", "algorithm": "ed25519",
 *       "tier": "official", "label": "...",
 *       "issued_at": "...", "not_after": "...",
 *       "root_key_id": "...", "signature": "base64:..."
 *     }
 *
 * The signature covers every other field, in CanonicalJson form.
 * `not_after` is advisory: a signature carries no trusted time, so an expiry
 * that failed verification would break every extension signed before it.
 */
final class KeyCertificate
{
    public const TYPE = 'dixlase-key-certificate';

    public const VERSION = 1;

    /**
     * @param  array<string, mixed>  $document  the certificate as received
     */
    private function __construct(
        public readonly string $keyId,
        public readonly string $publicKey,
        public readonly string $tier,
        public readonly ?string $label,
        public readonly ?CarbonImmutable $notAfter,
        public readonly string $rootKeyId,
        private readonly array $document,
    ) {}

    /**
     * Read a certificate, or null when it is not one this core understands.
     * Reading proves nothing: call verifiesFor() before trusting it.
     */
    public static function fromArray(mixed $document): ?self
    {
        if (! is_array($document)
            || ($document['type'] ?? null) !== self::TYPE
            || ($document['version'] ?? null) !== self::VERSION
            || ($document['algorithm'] ?? null) !== 'ed25519') {
            return null;
        }

        foreach (['key_id', 'public_key', 'tier', 'root_key_id', 'signature'] as $field) {
            if (! is_string($document[$field] ?? null) || $document[$field] === '') {
                return null;
            }
        }

        $label = $document['label'] ?? null;

        return new self(
            keyId: $document['key_id'],
            publicKey: $document['public_key'],
            tier: $document['tier'],
            label: is_string($label) && $label !== '' ? $label : null,
            notAfter: self::date($document['not_after'] ?? null),
            rootKeyId: $document['root_key_id'],
            document: $document,
        );
    }

    /**
     * Whether a pinned root signed this certificate for $keyId, and may
     * grant the tier it names.
     */
    public function verifiesFor(string $keyId): bool
    {
        if ($this->keyId !== $keyId) {
            return false;
        }

        $rootKey = PinnedRootKeys::get($this->rootKeyId);
        if ($rootKey === null || ! PinnedRootKeys::mayGrant($this->rootKeyId, $this->tier)) {
            return false;
        }

        $signed = $this->document;
        unset($signed['signature']);

        return Ed25519::verifies($signed, $this->document['signature'], $rootKey);
    }

    public function isPastNotAfter(): bool
    {
        return $this->notAfter !== null && $this->notAfter->endOfDay()->isPast();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->document;
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
