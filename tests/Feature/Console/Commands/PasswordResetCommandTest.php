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

use App\Models\AuditLog;
use App\Models\Member;
use App\Models\MemberLoginAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

class PasswordResetCommandTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'Brand-New-Passw0rd';

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::factory()->create(['account_name' => 'locked-member']);
    }

    private function reset(string $identifier, string $password = self::NEW_PASSWORD, string $again = self::NEW_PASSWORD): PendingCommand
    {
        return $this->artisan('dls:security:reset-password', [
            '--member' => $identifier,
            '--reason' => 'mail is down',
            '--force' => true,
        ])
            ->expectsQuestion(__('admin/command/reset-password.password_prompt'), $password)
            ->expectsQuestion(__('admin/command/reset-password.password_confirmation_prompt'), $again);
    }

    private function assertPasswordIs(string $password): void
    {
        $this->assertTrue(Hash::check($password, $this->member->fresh()->password));
    }

    public function test_the_member_is_found_by_id_email_or_account_name(): void
    {
        foreach ([(string) $this->member->id, $this->member->email, 'locked-member'] as $i => $identifier) {
            $this->reset($identifier, self::NEW_PASSWORD.$i, self::NEW_PASSWORD.$i)->assertExitCode(0)->run();

            $this->assertPasswordIs(self::NEW_PASSWORD.$i);
        }
    }

    public function test_the_reset_takes_the_account_back(): void
    {
        $this->member->forceFill(['pending_email' => 'other@example.test'])->save();
        DB::table('members_sessions')->insert([
            'id' => 'old-session',
            'member_id' => $this->member->id,
            'payload' => '',
            'last_activity' => time(),
        ]);
        MemberLoginAttempt::recordAttempt('locked-member', '192.0.2.1');
        MemberLoginAttempt::recordAttempt($this->member->email, '192.0.2.1');

        $this->reset('locked-member')->assertExitCode(0)->run();

        $this->assertNull($this->member->fresh()->pending_email);
        $this->assertDatabaseMissing('members_sessions', ['id' => 'old-session']);
        $this->assertSame(0, MemberLoginAttempt::count());

        $entry = AuditLog::where('action', 'password_emergency_reset')->sole();
        $this->assertSame('mail is down', $entry->context['reason']);
        $this->assertStringNotContainsString(self::NEW_PASSWORD, $entry->toJson());
    }

    public function test_a_password_the_site_does_not_accept_changes_nothing(): void
    {
        $this->reset('locked-member', 'short', 'short')->assertExitCode(1)->run();
        $this->reset('locked-member', self::NEW_PASSWORD, 'Another-Passw0rd')->assertExitCode(1)->run();

        $this->assertPasswordIs('password');
    }

    public function test_an_unknown_member_is_refused(): void
    {
        $this->artisan('dls:security:reset-password', ['--member' => 'nobody', '--reason' => 'test'])
            ->expectsOutput(__('admin/command/reset-password.member_not_found', ['identifier' => 'nobody']))
            ->assertExitCode(1);
    }

    public function test_declining_the_confirmation_changes_nothing(): void
    {
        $this->artisan('dls:security:reset-password', ['--member' => 'locked-member', '--reason' => 'test'])
            ->expectsConfirmation(__('admin/command/reset-password.confirm', [
                'name' => $this->member->display_name,
                'email' => $this->member->email,
            ]), 'no')
            ->assertExitCode(0)
            ->run();

        $this->assertPasswordIs('password');
    }
}
