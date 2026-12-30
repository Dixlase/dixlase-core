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

namespace Tests\Feature\Console\Commands;

use App\Services\MailBypassService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailBypassCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Regression: enable bypass used to crash on the audit log call because
     * AuditService::log() was being invoked statically with named arguments.
     */
    public function test_enable_runs_without_audit_dispatch_error(): void
    {
        $this->artisan('dls:security:mail-bypass', [
            'action' => 'enable',
            '--reason' => 'test',
        ])
            ->expectsConfirmation(__('admin/command/mail-bypass.confirm_enable'), 'yes')
            ->assertExitCode(0);
    }

    public function test_a_password_reset_without_an_email_is_refused(): void
    {
        foreach (['password_reset', 'all'] as $scope) {
            $this->artisan('dls:security:mail-bypass', [
                'action' => 'enable',
                '--scope' => $scope,
                '--reason' => 'test',
            ])
                ->expectsOutput(__('admin/command/mail-bypass.password_reset_not_supported'))
                ->assertExitCode(1);
        }

        $this->assertFalse(MailBypassService::isActive());
    }

    public function test_the_remaining_time_is_a_whole_number_of_minutes(): void
    {
        MailBypassService::enable(30, 'two_fa', 'test');
        $this->travel(90)->seconds();

        $this->assertSame(29, MailBypassService::getStatus()['remaining_minutes']);
    }
}
