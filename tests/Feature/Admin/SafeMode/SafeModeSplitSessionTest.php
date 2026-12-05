<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

namespace Tests\Feature\Admin\SafeMode;

use App\Enums\MemberRole;
use App\Enums\SafeMode;
use App\Models\Member;
use App\Services\Auth\SignedInMemberResolver;
use App\Services\SafeModeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Safe mode across the split session (#1151).
 *
 * Under the guard-aware driver the admin panel and the front share one
 * cookie but keep two session rows: `members_sessions` and `sessions`.
 * Safe mode is kept in the admin row only, and a front request has to read
 * it from there. The suite runs on the array driver, so the admin row is
 * written by hand and the guard sees nobody, as on a real front request
 * (the same setup as SignedInMemberResolverTest).
 */
class SafeModeSplitSessionTest extends TestCase
{
    use RefreshDatabase;

    private const SESSION_ID = 'Rk2wq9ZbY7mX4pT1vN8cL5dH3jS6gA0eF2uK9oQi';

    protected function setUp(): void
    {
        parent::setUp();

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        config(['session.driver' => 'guard-aware-database']);

        $session = $this->app['session']->driver();
        $session->setId(self::SESSION_ID);
        $session->start();
        request()->setLaravelSession($session);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        $_SERVER['INSTALLED'] = 'false';

        parent::tearDown();
    }

    public function test_a_front_request_reads_safe_mode_from_the_admin_session(): void
    {
        $this->writeAdminSession($this->superAdmin(), ['safe_mode_theme' => true]);

        // The split itself: nothing in this (front) session, nobody on the guard.
        $this->assertNull(session('safe_mode_theme'));
        $this->assertFalse(auth('member')->check());

        $service = app(SafeModeService::class);

        $this->assertTrue($service->isActive(SafeMode::Theme));
        $this->assertFalse($service->isActive(SafeMode::Csp));
    }

    public function test_csp_safe_mode_from_the_admin_session_reaches_the_front(): void
    {
        $this->writeAdminSession($this->superAdmin(), ['safe_mode_csp' => true]);

        // CspBuilder answers an empty policy in CSP safe mode.
        $this->assertSame('', app(\App\Services\Csp\CspBuilder::class)->build());
    }

    public function test_nothing_is_read_without_a_live_admin_session(): void
    {
        $member = $this->superAdmin();

        // An idle admin row is not a signed-in member.
        $this->writeAdminSession($member, ['safe_mode_theme' => true], time() - 86400 * 7);
        $this->assertFalse(app(SafeModeService::class)->isActive(SafeMode::Theme));

        DB::table('members_sessions')->delete();
        app(SignedInMemberResolver::class)->forget();
        $this->assertFalse(app(SafeModeService::class)->isActive(SafeMode::Theme));
    }

    public function test_a_safe_link_on_the_front_reaches_the_confirmation(): void
    {
        // A super admin the guard cannot see, as on a real front request.
        $member = $this->superAdmin();
        $this->app->instance(SignedInMemberResolver::class, new class($member) extends SignedInMemberResolver
        {
            public function __construct(private Member $member) {}

            public function resolve(): ?Member
            {
                return $this->member;
            }

            public function adminSessionValue(string $key): mixed
            {
                return null;
            }
        });
        Route::middleware('web')->get('/test-front-page', fn () => response('front'));

        $this->get('/test-front-page?safe=theme')->assertRedirect(route('admin.safe-mode.confirm', [
            'modes' => 'theme',
            'return' => url('/test-front-page'),
        ]));
    }

    private function superAdmin(): Member
    {
        return Member::factory()->create(['role' => MemberRole::SUPER_ADMIN]);
    }

    /**
     * Write the admin session row under the shared session id.
     *
     * @param  array<string, mixed>  $data
     */
    private function writeAdminSession(Member $member, array $data, ?int $lastActivity = null): void
    {
        DB::table('members_sessions')->insert([
            'id' => self::SESSION_ID,
            'member_id' => $member->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => base64_encode(serialize($data)),
            'last_activity' => $lastActivity ?? time(),
        ]);
    }
}
