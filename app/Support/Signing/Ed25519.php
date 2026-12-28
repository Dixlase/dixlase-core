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

use Throwable;

/**
 * Detached Ed25519 verification over a canonical JSON document, for the
 * documents a pinned root key signs. Any malformed input is "does not
 * verify", never an exception.
 */
final class Ed25519
{
    /**
     * @param  array<mixed>  $document  the document without its signature
     */
    public static function verifies(array $document, mixed $signature, string $publicKey): bool
    {
        if (! is_string($signature) || ! function_exists('sodium_crypto_sign_verify_detached')) {
            return false;
        }

        $signatureBinary = base64_decode(self::strip($signature), true);
        $keyBinary = base64_decode(self::strip($publicKey), true);
        if ($signatureBinary === false || $keyBinary === false
            || strlen($signatureBinary) !== SODIUM_CRYPTO_SIGN_BYTES
            || strlen($keyBinary) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return false;
        }

        try {
            return sodium_crypto_sign_verify_detached($signatureBinary, CanonicalJson::encode($document), $keyBinary);
        } catch (Throwable) {
            return false;
        }
    }

    private static function strip(string $encoded): string
    {
        return str_starts_with($encoded, 'base64:') ? substr($encoded, 7) : $encoded;
    }
}
