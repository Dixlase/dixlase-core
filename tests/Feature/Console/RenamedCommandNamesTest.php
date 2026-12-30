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

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Core commands share the dls: prefix and one name each (#1404). The names
 * they had before stay as aliases until GA.
 */
class RenamedCommandNamesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function renamed(): array
    {
        $pairs = [
            'dixlase:csp:status' => 'dls:csp:status',
            'dixlase:csp:enable' => 'dls:csp:enable',
            'dixlase:csp:disable' => 'dls:csp:disable',
            'dixlase:csp:set' => 'dls:csp:set',
            'dixlase:csp:set-admin' => 'dls:csp:set-admin',
            'security:admin-url' => 'dls:security:admin-url',
            'security:reset' => 'dls:security:reset',
            'security:reset-ip' => 'dls:security:reset-ip',
            'security:reset-password' => 'dls:security:reset-password',
            'security:rbac-recovery' => 'dls:security:rbac-recovery',
            'security:two-fa-recovery' => 'dls:security:two-fa-recovery',
            'security:mail-bypass' => 'dls:security:mail-bypass',
            'dls:admin:captcha-bypass' => 'dls:security:captcha-bypass',
            'dls:admin:captcha-failover' => 'dls:security:captcha-failover',
            'lockdown' => 'dls:security:lockdown',
            'audit:integrity' => 'dls:audit:integrity',
            'maintenance:check-auto-release' => 'dls:maintenance:check-auto-release',
            'webhooks:retry' => 'dls:webhooks:retry',
            'webhooks:dead-letters' => 'dls:webhooks:dead-letters',
            'dls:cleanup' => 'dls:database:cleanup',
            'dls:theme:enable' => 'dls:theme:switch',
        ];

        $cases = [];
        foreach ($pairs as $old => $new) {
            $cases[$old] = [$old, $new];
        }

        return $cases;
    }

    #[DataProvider('renamed')]
    public function test_the_old_name_is_an_alias_of_the_new_one(string $old, string $new): void
    {
        $commands = Artisan::all();

        $this->assertArrayHasKey($new, $commands);
        $this->assertSame($new, $commands[$new]->getName());
        $this->assertContains($old, $commands[$new]->getAliases());
    }

    public function test_running_the_old_name_names_the_new_one(): void
    {
        $this->artisan('dixlase:csp:status')
            ->expectsOutputToContain(__('admin/command/renamed.notice', ['old' => 'dixlase:csp:status', 'new' => 'dls:csp:status']))
            ->assertSuccessful();
    }

    public function test_running_the_new_name_says_nothing_about_renaming(): void
    {
        $this->artisan('dls:csp:status')
            ->doesntExpectOutputToContain('dixlase:csp:status')
            ->assertSuccessful();
    }
}
