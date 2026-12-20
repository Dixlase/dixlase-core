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

declare(strict_types=1);

namespace Tests\Unit\Database\Factories;

use App\Enums\MemberRole;
use Database\Factories\MemberFactory;
use Tests\TestCase;

/**
 * Guards that core's superAdmin state can be used at all (#1310).
 *
 * It named MemberRole::SuperAdmin, while the case is SUPER_ADMIN, so calling
 * it raised "Undefined constant" rather than returning a member. Nothing
 * called it: every test that needs a super administrator passes the role to
 * create(), or writes a helper of its own, so the state was never exercised
 * and the break stayed invisible. PHPStan does not see it either, because
 * phpstan.neon analyses app, config and routes, and database/ is not among
 * them.
 *
 * Like MemberFactoryTwoFaModeTest, this instantiates core's factory directly:
 * tests/TestCase prefers a development plugin's factory when that plugin is on
 * disk, and a test that went through Member::factory() would exercise that one
 * instead of core's own definition.
 */
class MemberFactorySuperAdminTest extends TestCase
{
    public function test_super_admin_state_sets_the_super_admin_role(): void
    {
        $member = (new MemberFactory())->superAdmin()->make();

        $this->assertSame(
            MemberRole::SUPER_ADMIN,
            $member->role,
            "core's MemberFactory superAdmin state must set the SUPER_ADMIN role"
        );
    }

    public function test_the_default_state_is_not_a_super_administrator(): void
    {
        // The state has to be asked for. The factory's own default is ADMIN,
        // so a test that forgets superAdmin() must not get the higher role by
        // accident.
        $member = (new MemberFactory())->make();

        $this->assertNotSame(MemberRole::SUPER_ADMIN, $member->role);
    }
}
