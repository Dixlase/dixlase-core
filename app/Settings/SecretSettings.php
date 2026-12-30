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

namespace App\Settings;

use App\Services\Site\SettingDefinition;
use Illuminate\Support\Str;

/**
 * @internal For Core use only. Do not reference from plugins/themes
 *
 * Decides which settings hold a secret, from the words in their name, so
 * that output leaving the admin panel can mask them (#1434). It also covers
 * the settings an extension registers.
 */
final class SecretSettings
{
    public const MASK = '********';

    /** Words, in the singular, that mark a value as secret. */
    private const WORDS = ['password', 'passwd', 'passphrase', 'secret', 'token', 'key', 'credential'];

    /** Types that cannot hold a secret: `password_min_length`, `password_reset_enabled`. */
    private const HARMLESS_TYPES = ['int', 'integer', 'bool', 'boolean'];

    public static function isSecret(SettingDefinition $definition): bool
    {
        return ! in_array($definition->type, self::HARMLESS_TYPES, true)
            && self::isSecretName($definition->name);
    }

    /**
     * The value with every secret in it replaced. An empty secret is kept,
     * so it is still visible whether one is set.
     */
    public static function mask(SettingDefinition $definition, mixed $value): mixed
    {
        return self::maskValue($value, self::isSecret($definition));
    }

    private static function maskValue(mixed $value, bool $secret): mixed
    {
        if ($secret) {
            return $value === null || $value === '' || $value === [] ? $value : self::MASK;
        }

        if (! is_array($value)) {
            return $value;
        }

        // A number or a switch is no secret: `admin_mode_visibilities` maps
        // `settings.security.password` to a level.
        $masked = [];
        foreach ($value as $name => $item) {
            $masked[$name] = self::maskValue($item, is_string($name) && ! is_int($item) && ! is_bool($item) && self::isSecretName($name));
        }

        return $masked;
    }

    /**
     * Whole words only: `site_keywords` and `two_fa_passkey_mode` hold no key.
     */
    private static function isSecretName(string $name): bool
    {
        foreach (preg_split('/[^a-z0-9]+/', Str::snake($name)) ?: [] as $word) {
            if (in_array(Str::singular($word), self::WORDS, true)) {
                return true;
            }
        }

        return false;
    }
}
