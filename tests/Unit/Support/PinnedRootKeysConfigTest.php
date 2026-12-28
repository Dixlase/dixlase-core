<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

namespace Tests\Unit\Support;

use Tests\TestCase;

/**
 * The root keys core ships (#1369). Replacing one needs a core release, so
 * the shipped list is checked: two distinct, well-formed Ed25519 keys that
 * may grant only the official tier.
 */
class PinnedRootKeysConfigTest extends TestCase
{
    public function test_core_ships_two_distinct_root_keys_that_grant_only_official(): void
    {
        $roots = (require config_path('core-integrity.php'))['pinned_root_keys'];

        $this->assertSame(['dixlase-root-a', 'dixlase-root-b'], array_keys($roots));

        $decoded = [];
        foreach ($roots as $id => $root) {
            $this->assertStringStartsWith('base64:', $root['key'], $id);
            $raw = base64_decode(substr($root['key'], 7), true);
            $this->assertIsString($raw, $id);
            $this->assertSame(SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES, strlen($raw), $id);
            $this->assertSame(['official'], $root['tiers'], $id);
            $decoded[] = $raw;
        }

        $this->assertNotSame($decoded[0], $decoded[1]);
    }

    public function test_no_root_key_is_also_pinned_as_a_signing_key(): void
    {
        $config = require config_path('core-integrity.php');
        $signing = array_map(
            fn ($entry) => is_array($entry) ? $entry['key'] : $entry,
            $config['pinned_public_keys'],
        );

        foreach ($config['pinned_root_keys'] as $id => $root) {
            $this->assertNotContains($root['key'], $signing, $id);
        }
    }
}
