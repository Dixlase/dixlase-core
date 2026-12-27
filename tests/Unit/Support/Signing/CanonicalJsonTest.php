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

namespace Tests\Unit\Support\Signing;

use App\Support\Signing\CanonicalJson;
use PHPUnit\Framework\TestCase;

/**
 * The bytes a root key signs (#1369). The signer has to produce exactly the
 * same string, so the rule is pinned here.
 */
class CanonicalJsonTest extends TestCase
{
    public function test_object_keys_are_sorted_at_every_depth_and_lists_keep_their_order(): void
    {
        $encoded = CanonicalJson::encode([
            'b' => 1,
            'a' => ['z' => true, 'y' => [3, 1, 2]],
            'c' => [['k' => 'v', 'j' => 'é/x']],
        ]);

        $this->assertSame('{"a":{"y":[3,1,2],"z":true},"b":1,"c":[{"j":"é/x","k":"v"}]}', $encoded);
    }
}
