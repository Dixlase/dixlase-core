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

namespace App\DTO\Plugin;

/**
 * What core believes about a signing key_id (#1369): the public key to
 * verify with, the tier and name core vouches for, and where that belief
 * comes from. See App\Services\Plugin\SigningKeyTrust.
 */
final class TrustedSigningKey
{
    /** Withdrawn by the signed revocation list: verify nothing with it. */
    public const SOURCE_REVOKED = 'revoked';

    /** Pinned in core's own config. */
    public const SOURCE_PINNED = 'pinned';

    /** Vouched for by a certificate from a pinned root key. */
    public const SOURCE_CERTIFIED = 'certified';

    /** Fetched from the key-publishing service with nothing vouching for it. */
    public const SOURCE_FETCHED = 'fetched';

    /** Not pinned, and the service could not be asked and nothing is cached. */
    public const SOURCE_UNRESOLVED = 'unresolved';

    public function __construct(
        public readonly string $keyId,
        public readonly string $source,
        public readonly ?string $publicKey = null,
        public readonly ?string $tier = null,
        public readonly ?string $label = null,
    ) {}

    public function isRevoked(): bool
    {
        return $this->source === self::SOURCE_REVOKED;
    }
}
