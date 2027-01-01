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

declare(strict_types=1);

namespace App\Services\Security;

use App\Contracts\Security\SecretProviderInterface;

/**
 * Default secret provider: reads real process environment variables.
 *
 * It looks the key up in getenv(), then $_ENV, then $_SERVER, and never
 * through Laravel's env() helper. Under `php artisan config:cache` the
 * framework stops loading `.env`, so a value that exists only in `.env` is
 * visible while the config is not cached and absent once it is: work in
 * development, null in production. Reading the environment directly makes
 * the promise the same either way — a secret must reach the process as an
 * environment variable (the container's environment, an `env_file`, a
 * secret-injecting wrapper such as `op run`). A `.env` entry is not part of
 * that promise.
 *
 * Acts as the Phase 1 stand-in until the Zero Trust roadmap delivers
 * managed-secret-store integrations (Vault, AWS KMS, GCP Secret Manager).
 * Operators who require rotation, audit, or KMS-backed keys can rebind
 * {@see SecretProviderInterface} to a plugin-supplied implementation.
 */
final class EnvSecretProvider implements SecretProviderInterface
{
    public function get(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);

        if ($value === false) {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
        }

        if ($value === null || $value === false || ! is_scalar($value)) {
            return $default;
        }

        return (string) $value;
    }
}
