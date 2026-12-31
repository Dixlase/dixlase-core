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

namespace Tests\Feature\Admin\Profile;

use App\Actions\Member\UpdateMemberAction;
use App\Actors\MemberActor;
use App\Enums\MemberRole;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\RequireRecentAuthentication;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\SiteSetting;
use App\Notifications\MemberEmailChangeNotice;
use App\Notifications\MemberVerifyEmailNotification;
use App\Session\GuardAwareDatabaseSessionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Core #1145: a password change ends the member's other sessions, and an
 * e-mail change is reported to the address being replaced.
 */
class CredentialChangeTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'Another-Passw0rd!';

    private Member $owner;

    private Member $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            ContentSecurityPolicy::class,
            EnsureEmailIsVerified::class,
            RequireRecentAuthentication::class,
        ]);

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';

        $adminTheme = config('themes.admin_theme', 'admin');
        View::addNamespace('admin', [resource_path("views/{$adminTheme}")]);

        config(['session.driver' => 'guard-aware-database']);
        // The session lottery would sometimes delete the expired rows these
        // tests insert before the code under test counts them (#1349).
        config(['session.lottery' => [0, 100]]);
        GuardAwareDatabaseSessionHandler::forgetStartedAtColumn();

        $this->owner = $this->makeMember('owner', MemberRole::SUPER_ADMIN);
        $this->staff = $this->makeMember('staff', MemberRole::ADMIN);

        Notification::fake();
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        unset($_ENV['INSTALLED']);
        GuardAwareDatabaseSessionHandler::forgetStartedAtColumn();

        parent::tearDown();
    }

    public function test_changing_one_s_password_ends_every_other_session_and_keeps_this_one(): void
    {
        $this->memberSession($this->staff, 'elsewhere');
        $this->memberSession($this->staff, 'elsewhere-expired', time() - (config('session.lifetime') + 1) * 60);
        $this->memberSession($this->owner, 'someone-else');

        $this->actingAs($this->staff, 'member')->get(route('admin.profile.password'))->assertOk();
        $before = session()->getId();
        $this->assertDatabaseHas('members_sessions', ['id' => $before, 'member_id' => $this->staff->id]);

        $this->withCookie(config('session.cookie'), $before)
            ->post(route('admin.profile.password.update'), [
                'password' => self::NEW_PASSWORD,
                'password_confirmation' => self::NEW_PASSWORD,
            ])
            ->assertRedirect(route('admin.profile.password'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', __('admin/profile/common.password_updated'));

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $this->staff->fresh()->password));
        $this->assertNull($this->staff->fresh()->remember_token);

        // The session in use goes on, under an id a copied cookie does not have.
        $after = session()->getId();
        $this->assertNotSame($before, $after);
        $this->assertSame([$after], DB::table('members_sessions')->where('member_id', $this->staff->id)->pluck('id')->all());
        $this->assertDatabaseHas('members_sessions', ['id' => 'someone-else']);

        $row = AuditLog::where('action', AuditLog::ACTION_SESSION_DESTROYED)->sole();
        $this->assertSame($this->staff->id, $row->target_id);
        $this->assertSame(2, $row->context['sessions']);
        $this->assertSame('password_changed', $row->context['reason']);
        $this->assertFalse($row->context['by_other_member']);

        $this->withCookie(config('session.cookie'), $after)
            ->get(route('admin.profile.password'))
            ->assertOk();
    }

    public function test_saving_the_password_form_empty_ends_nothing(): void
    {
        $this->memberSession($this->staff, 'elsewhere');

        $this->actingAs($this->staff, 'member')
            ->post(route('admin.profile.password.update'), ['password' => '', 'password_confirmation' => ''])
            ->assertRedirect();

        $this->assertDatabaseHas('members_sessions', ['id' => 'elsewhere']);
        $this->assertSame('remember-me', $this->staff->fresh()->remember_token);
    }

    public function test_setting_another_member_s_password_ends_all_of_their_sessions(): void
    {
        $this->memberSession($this->staff, 'staff-a');
        $this->memberSession($this->owner, 'owner-a');

        $this->actingAs($this->owner, 'member');
        (new UpdateMemberAction($this->staff))->execute(new MemberActor($this->owner), ['password' => self::NEW_PASSWORD]);

        $this->assertDatabaseMissing('members_sessions', ['id' => 'staff-a']);
        $this->assertDatabaseHas('members_sessions', ['id' => 'owner-a']);
        $this->assertNull($this->staff->fresh()->remember_token);
        $this->assertTrue(AuditLog::where('action', AuditLog::ACTION_SESSION_DESTROYED)->sole()->context['by_other_member']);
    }

    public function test_editing_a_member_without_a_password_keeps_their_sessions(): void
    {
        $this->memberSession($this->staff, 'staff-a');

        (new UpdateMemberAction($this->staff))->execute(new MemberActor($this->owner), ['display_name' => 'Renamed', 'password' => '']);

        $this->assertDatabaseHas('members_sessions', ['id' => 'staff-a']);
        Notification::assertNothingSent();
    }

    public function test_an_email_change_that_waits_for_confirmation_is_reported_to_the_current_address(): void
    {
        $this->mailServerTested();

        $this->saveProfileWithEmail('new@example.com');

        $this->assertSame('staff@example.com', $this->staff->fresh()->email);
        $this->assertSame('new@example.com', $this->staff->fresh()->pending_email);
        Notification::assertSentTo($this->staff, MemberVerifyEmailNotification::class);
        $this->assertNoticeSentTo('staff@example.com', pending: true);
    }

    public function test_saving_other_fields_keeps_an_email_change_waiting_for_confirmation(): void
    {
        $this->mailServerTested();
        $this->saveProfileWithEmail('new@example.com');

        // The form shows the current address while the change is pending
        $this->actingAs($this->staff, 'member')
            ->post(route('admin.profile.basic.update'), [
                'account_name' => $this->staff->account_name,
                'display_name' => 'Renamed',
                'email' => 'staff@example.com',
                'locale' => 'ja',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $this->staff->fresh()->display_name);
        $this->assertSame('staff@example.com', $this->staff->fresh()->email);
        $this->assertSame('new@example.com', $this->staff->fresh()->pending_email);
    }

    public function test_an_email_change_that_applies_at_once_is_reported_to_the_previous_address(): void
    {
        $this->saveProfileWithEmail('new@example.com');

        $this->assertSame('new@example.com', $this->staff->fresh()->email);
        $this->assertNoticeSentTo('staff@example.com', pending: false);
    }

    public function test_saving_the_profile_with_the_same_address_reports_nothing(): void
    {
        $this->saveProfileWithEmail('staff@example.com');

        Notification::assertNothingSent();
    }

    public function test_an_email_change_from_the_member_edit_form_is_reported_too(): void
    {
        $this->withoutDefer();

        (new UpdateMemberAction($this->staff))->execute(new MemberActor($this->owner), ['email' => 'new@example.com']);

        $this->assertNoticeSentTo('staff@example.com', pending: false);
    }

    public function test_the_notice_says_when_from_where_and_what_to_do_without_the_new_address(): void
    {
        foreach (['pending' => true, 'applied' => false] as $state => $pending) {
            $mail = (new MemberEmailChangeNotice('Staff', $pending, '2026-12-22 10:00:00 UTC', '203.0.113.7'))
                ->toMail(new AnonymousNotifiable());
            $body = implode("\n", $mail->introLines);

            $this->assertStringContainsString('2026-12-22 10:00:00 UTC', $body);
            $this->assertStringContainsString('203.0.113.7', $body);
            $this->assertStringContainsString(__('mail.email-change-notice.unexpected_'.$state), $body);
            $this->assertStringNotContainsString('mail.email-change-notice', $mail->subject.$mail->greeting.$body.$mail->salutation);
        }
    }

    private function saveProfileWithEmail(string $email): void
    {
        $this->actingAs($this->staff, 'member')
            ->post(route('admin.profile.basic.update'), [
                'account_name' => $this->staff->account_name,
                'display_name' => $this->staff->display_name,
                'email' => $email,
                'email_confirmation' => $email,
                'locale' => 'ja',
            ])
            ->assertRedirect(route('admin.profile.basic'))
            ->assertSessionHasNoErrors();
    }

    private function assertNoticeSentTo(string $address, bool $pending): void
    {
        Notification::assertSentOnDemandTimes(MemberEmailChangeNotice::class, 1);
        Notification::assertSentOnDemand(
            MemberEmailChangeNotice::class,
            fn (MemberEmailChangeNotice $notice, array $channels, object $notifiable) => $notifiable->routes['mail'] === $address
                && $notice->pending === $pending
                && $notice->ip === '127.0.0.1'
                && $notice->locale === $this->staff->fresh()->locale?->value
        );
    }

    private function mailServerTested(): void
    {
        foreach (['mail_connection_tested', 'mail_send_tested', 'mail_receive_tested'] as $key) {
            SiteSetting::setValue($key, '1');
        }
    }

    private function makeMember(string $name, MemberRole $role): Member
    {
        return Member::factory()->create([
            'account_name' => $name,
            'display_name' => ucfirst($name),
            'email' => $name.'@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'locale' => 'en',
            'role' => $role,
            'status' => 1,
            'remember_token' => 'remember-me',
        ]);
    }

    private function memberSession(Member $member, string $id, ?int $lastActivity = null): void
    {
        DB::table('members_sessions')->insert([
            'id' => $id,
            'member_id' => $member->id,
            'ip_address' => '203.0.113.7',
            'user_agent' => 'Mozilla/5.0',
            'payload' => '',
            'last_activity' => $lastActivity ?? time(),
        ]);
    }
}
