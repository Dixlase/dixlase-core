<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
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

namespace Tests\Feature\Admin\Members;

use App\Enums\MemberRole;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * The send-verification button clears the verification and ends every
 * session, so it follows the edit form's rule (#1230): it is refused on your
 * own account and on the initial admin while they are verified, and the edit
 * screen disables it there with the reason.
 */
class VerificationEmailLockoutTest extends TestCase
{
    use BypassesRecentAuthentication;
    use RefreshDatabase;

    private Member $owner;

    private Member $admin;

    private Member $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            ContentSecurityPolicy::class,
            EnsureEmailIsVerified::class,
        ]);

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';

        $adminTheme = config('themes.admin_theme', 'admin');
        View::addNamespace('admin', [resource_path("views/{$adminTheme}")]);

        $this->owner = $this->member(['id' => 1, 'account_name' => 'owner', 'role' => MemberRole::SUPER_ADMIN]);
        $this->admin = $this->member(['account_name' => 'admin', 'role' => MemberRole::SUPER_ADMIN]);
        $this->editor = $this->member(['account_name' => 'editor', 'role' => MemberRole::EDITOR]);

        Notification::fake();
        SiteSetting::setValue('mail_connection_tested', true);
        SiteSetting::setValue('mail_send_tested', true);
        SiteSetting::setValue('mail_receive_tested', true);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        unset($_ENV['INSTALLED']);

        parent::tearDown();
    }

    #[Test]
    public function sending_to_your_own_verified_account_is_refused(): void
    {
        $this->memberSession($this->admin, 'admin-a');

        $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.members.send-verification-email', $this->admin))
            ->assertStatus(422)
            ->assertJsonPath('message', __('admin/members/validation.own_verification_locked'));

        $this->assertUntouched($this->admin, 'admin-a');
    }

    #[Test]
    public function sending_to_the_verified_initial_admin_is_refused(): void
    {
        $this->memberSession($this->owner, 'owner-a');

        $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.members.send-verification-email', $this->owner))
            ->assertStatus(422)
            ->assertJsonPath('message', __('admin/members/validation.initial_admin_verification_locked'));

        $this->assertUntouched($this->owner, 'owner-a');
    }

    #[Test]
    public function sending_to_another_member_still_works(): void
    {
        $this->memberSession($this->editor, 'editor-a');

        $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.members.send-verification-email', $this->editor))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNull($this->editor->fresh()->email_verified_at);
        $this->assertSame(0, DB::table('members_sessions')->where('member_id', $this->editor->id)->count());
    }

    #[Test]
    public function resending_to_an_unverified_initial_admin_is_allowed(): void
    {
        // Nothing is taken away from an account that is not verified yet.
        $this->owner->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->admin, 'member')
            ->postJson(route('admin.members.send-verification-email', $this->owner))
            ->assertOk();
    }

    #[Test]
    public function the_edit_screen_disables_the_button_with_the_reason(): void
    {
        $locked = $this->actingAs($this->admin, 'member')
            ->get(route('admin.members.edit', $this->owner));
        $locked->assertOk();
        $locked->assertSee(__('admin/members/validation.initial_admin_verification_locked'));
        $locked->assertDontSee('$sendVerificationEmail(', false);

        $open = $this->actingAs($this->admin, 'member')
            ->get(route('admin.members.edit', $this->editor));
        $open->assertOk();
        $open->assertDontSee(__('admin/members/validation.initial_admin_verification_locked'));
        $open->assertSee('$sendVerificationEmail('.$this->editor->id.')', false);
    }

    private function member(array $attributes): Member
    {
        return Member::factory()->create(array_merge([
            'email' => $attributes['account_name'].'@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'status' => 1,
        ], $attributes));
    }

    private function memberSession(Member $member, string $id): void
    {
        DB::table('members_sessions')->insert([
            'id' => $id,
            'member_id' => $member->id,
            'payload' => '',
            'last_activity' => time(),
        ]);
    }

    private function assertUntouched(Member $member, string $sessionId): void
    {
        $this->assertNotNull($member->fresh()->email_verified_at, 'The verification must not be cleared.');
        $this->assertTrue(DB::table('members_sessions')->where('id', $sessionId)->exists(), 'The sessions must not be ended.');
    }
}
