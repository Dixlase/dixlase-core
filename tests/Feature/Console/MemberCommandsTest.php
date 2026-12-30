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

use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\SiteSetting;
use App\Notifications\AdminResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The dls:member:* commands (#1412).
 */
class MemberCommandsTest extends TestCase
{
    use RefreshDatabase;

    private Member $owner;

    protected function setUp(): void
    {
        parent::setUp();

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        config()->set('app.installed', true);

        // ID 1, the initial admin
        $this->owner = $this->member('owner', MemberRole::SUPER_ADMIN);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_list_filters_and_prints_json_without_secrets(): void
    {
        $this->member('alice', MemberRole::EDITOR);
        $this->member('bob', MemberRole::CONTRIBUTOR, MemberStatus::Inactive);

        Artisan::call('dls:member:list', ['--json' => true]);
        $out = json_decode(Artisan::output(), true);
        $this->assertSame(3, $out['total']);
        $this->assertArrayNotHasKey('password', $out['members'][0]);
        $this->assertArrayNotHasKey('remember_token', $out['members'][0]);

        Artisan::call('dls:member:list', ['--role' => 'editor', '--json' => true]);
        $this->assertSame(['alice'], array_column(json_decode(Artisan::output(), true)['members'], 'account_name'));

        Artisan::call('dls:member:list', ['--status' => 'inactive', '--json' => true]);
        $this->assertSame(['bob'], array_column(json_decode(Artisan::output(), true)['members'], 'account_name'));

        Artisan::call('dls:member:list', ['--search' => 'ali', '--json' => true]);
        $this->assertSame(['alice'], array_column(json_decode(Artisan::output(), true)['members'], 'account_name'));

        $this->assertSame(1, Artisan::call('dls:member:list', ['--role' => 'king']));
    }

    public function test_show_takes_an_id_an_email_or_an_account_name(): void
    {
        $alice = $this->member('alice', MemberRole::EDITOR);

        foreach ([(string) $alice->id, 'alice@example.com', 'alice'] as $identifier) {
            Artisan::call('dls:member:show', ['member' => $identifier, '--json' => true]);
            $out = json_decode(Artisan::output(), true);
            $this->assertSame($alice->id, $out['id']);
            $this->assertSame('editor', $out['role']);
            $this->assertSame('active', $out['status']);
        }

        $this->assertSame(1, Artisan::call('dls:member:show', ['member' => 'nobody']));
    }

    public function test_create_reads_the_password_from_a_hidden_prompt(): void
    {
        $this->artisan('dls:member:create', ['account_name' => 'carol', 'email' => 'carol@example.com', '--role' => 'editor', '--as' => 'owner'])
            ->expectsQuestion(__('admin/members/member_command.password_prompt'), 'Str0ng-Passw0rd')
            ->expectsQuestion(__('admin/members/member_command.password_confirmation_prompt'), 'Str0ng-Passw0rd')
            ->assertSuccessful();

        $carol = Member::where('account_name', 'carol')->firstOrFail();
        $this->assertSame(MemberRole::EDITOR, $carol->role);
        $this->assertSame(MemberStatus::Active, $carol->status);
        $this->assertTrue(Hash::check('Str0ng-Passw0rd', (string) $carol->password));
        $this->assertTrue(AuditLog::where('action', 'member.created')->exists());
    }

    public function test_create_without_a_terminal_needs_the_password_link(): void
    {
        $this->artisan('dls:member:create', ['account_name' => 'carol', 'email' => 'carol@example.com', '--role' => 'editor', '--as' => 'owner', '--no-interaction' => true])
            ->assertFailed();
        $this->assertFalse(Member::where('account_name', 'carol')->exists());

        // No tested mail server: no link can be sent
        $this->artisan('dls:member:create', ['account_name' => 'carol', 'email' => 'carol@example.com', '--role' => 'editor', '--as' => 'owner', '--send-password-link' => true])
            ->assertFailed();
        $this->assertFalse(Member::where('account_name', 'carol')->exists());
    }

    public function test_create_with_the_password_link_emails_it(): void
    {
        Notification::fake();
        foreach (['mail_connection_tested', 'mail_send_tested', 'mail_receive_tested'] as $key) {
            SiteSetting::setValue($key, '1');
        }

        Artisan::call('dls:member:create', ['account_name' => 'carol', 'email' => 'carol@example.com', '--role' => 'contributor', '--as' => 'owner', '--send-password-link' => true, '--json' => true]);
        $out = json_decode(Artisan::output(), true);

        $this->assertTrue($out['password_link_sent']);
        $carol = Member::where('account_name', 'carol')->firstOrFail();
        Notification::assertSentTo($carol, AdminResetPasswordNotification::class);
    }

    public function test_create_checks_the_input_and_the_role_hierarchy(): void
    {
        $this->member('admin', MemberRole::ADMIN);

        // Taken account name
        $this->assertSame(1, Artisan::call('dls:member:create', ['account_name' => 'owner', 'email' => 'x@example.com', '--role' => 'editor', '--as' => 'owner', '--dry-run' => true]));
        // No role
        $this->assertSame(1, Artisan::call('dls:member:create', ['account_name' => 'carol', 'email' => 'carol@example.com', '--as' => 'owner', '--dry-run' => true]));
        // A role above the actor's own
        $this->assertSame(1, Artisan::call('dls:member:create', ['account_name' => 'carol', 'email' => 'carol@example.com', '--role' => 'super_admin', '--as' => 'admin', '--dry-run' => true]));
        // No actor
        $this->assertSame(1, Artisan::call('dls:member:create', ['account_name' => 'carol', 'email' => 'carol@example.com', '--role' => 'editor', '--dry-run' => true]));

        $this->assertSame(0, Artisan::call('dls:member:create', ['account_name' => 'carol', 'email' => 'carol@example.com', '--role' => 'editor', '--as' => 'admin', '--dry-run' => true]));
        $this->assertFalse(Member::where('account_name', 'carol')->exists());
    }

    public function test_update_changes_only_the_options_given(): void
    {
        $alice = $this->member('alice', MemberRole::CONTRIBUTOR);

        $this->assertSame(0, Artisan::call('dls:member:update', ['member' => 'alice', '--role' => 'editor', '--display-name' => 'Alice A.', '--as' => 'owner']));

        $alice->refresh();
        $this->assertSame(MemberRole::EDITOR, $alice->role);
        $this->assertSame('Alice A.', $alice->display_name);
        $this->assertSame('alice@example.com', $alice->email);
        $this->assertTrue(AuditLog::where('action', 'member.updated')->exists());
    }

    public function test_update_dry_run_and_refusals_change_nothing(): void
    {
        $alice = $this->member('alice', MemberRole::CONTRIBUTOR);
        $this->member('admin', MemberRole::ADMIN);

        $this->assertSame(0, Artisan::call('dls:member:update', ['member' => 'alice', '--role' => 'editor', '--as' => 'owner', '--dry-run' => true]));
        $this->assertSame(MemberRole::CONTRIBUTOR, $alice->fresh()->role);

        // Nothing given, a bad e-mail, a role above the actor's, the initial admin's role
        $this->assertSame(1, Artisan::call('dls:member:update', ['member' => 'alice', '--as' => 'owner']));
        $this->assertSame(1, Artisan::call('dls:member:update', ['member' => 'alice', '--email' => 'not-an-email', '--as' => 'owner']));
        $this->assertSame(1, Artisan::call('dls:member:update', ['member' => 'alice', '--role' => 'super_admin', '--as' => 'admin']));
        $this->assertSame(1, Artisan::call('dls:member:update', ['member' => 'owner', '--role' => 'editor', '--as' => 'admin']));

        $this->assertSame(MemberRole::CONTRIBUTOR, $alice->fresh()->role);
        $this->assertSame(MemberRole::SUPER_ADMIN, $this->owner->fresh()->role);
    }

    public function test_delete_asks_first_and_protects_the_initial_admin(): void
    {
        $alice = $this->member('alice', MemberRole::EDITOR);

        $this->artisan('dls:member:delete', ['member' => 'alice', '--as' => 'owner'])
            ->expectsConfirmation(__('admin/members/member_command.confirm_delete'), 'no')
            ->assertFailed();
        $this->assertNotNull($alice->fresh());

        $this->assertSame(0, Artisan::call('dls:member:delete', ['member' => 'alice', '--as' => 'owner', '--dry-run' => true]));
        $this->assertNotNull($alice->fresh());

        $this->assertSame(1, Artisan::call('dls:member:delete', ['member' => 'owner', '--as' => 'owner', '--force' => true]));

        $this->assertSame(0, Artisan::call('dls:member:delete', ['member' => 'alice', '--as' => 'owner', '--force' => true]));
        $this->assertNull(Member::find($alice->id));
        $this->assertTrue(AuditLog::where('action', 'member.deleted')->exists());
    }

    public function test_sessions_are_listed_by_handle_and_ended(): void
    {
        config()->set('session.driver', 'guard-aware-database');
        $alice = $this->member('alice', MemberRole::EDITOR);
        foreach (['session-one', 'session-two'] as $id) {
            DB::table('members_sessions')->insert([
                'id' => $id, 'member_id' => $alice->id, 'payload' => '', 'last_activity' => time(),
                'ip_address' => '192.0.2.1', 'user_agent' => 'Mozilla/5.0 Firefox/130.0',
            ]);
        }

        Artisan::call('dls:member:sessions', ['member' => 'alice', '--json' => true]);
        $output = Artisan::output();
        $sessions = json_decode($output, true)['sessions'];
        $this->assertCount(2, $sessions);
        $this->assertStringNotContainsString('session-one', $output);

        $this->assertSame(0, Artisan::call('dls:member:logout', ['member' => 'alice', '--session' => $sessions[0]['session'], '--as' => 'owner']));
        $this->assertSame(1, DB::table('members_sessions')->where('member_id', $alice->id)->count());

        $this->assertSame(1, Artisan::call('dls:member:logout', ['member' => 'alice', '--session' => str_repeat('0', 32), '--as' => 'owner']));

        $this->assertSame(0, Artisan::call('dls:member:logout', ['member' => 'alice', '--as' => 'owner']));
        $this->assertSame(0, DB::table('members_sessions')->where('member_id', $alice->id)->count());
        $this->assertTrue(AuditLog::where('action', AuditLog::ACTION_FORCED_LOGOUT)->exists());
    }

    private function member(string $name, MemberRole $role, MemberStatus $status = MemberStatus::Active): Member
    {
        return Member::create([
            'account_name' => $name,
            'display_name' => ucfirst($name),
            'email' => $name.'@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
            'status' => $status,
        ]);
    }
}
