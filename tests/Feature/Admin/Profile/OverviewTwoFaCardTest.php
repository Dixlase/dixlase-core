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

use App\Enums\AuthenticationMode;
use App\Enums\MemberRole;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\RequireRecentAuthentication;
use App\Models\Member;
use App\Models\SecuritySetting;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * The overview's two-factor card shows the mode in effect, not only the member's own choice (issue #1482).
 */
class OverviewTwoFaCardTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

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

        $this->member = Member::factory()->create([
            'account_name' => 'staff',
            'email' => 'staff@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::ADMIN,
            'status' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        unset($_ENV['INSTALLED']);

        parent::tearDown();
    }

    public function test_card_says_enabled_when_the_site_forces_two_factor_on(): void
    {
        $this->markMailServerTested();
        SecuritySetting::setValue('two_fa_mode', AuthenticationMode::Always->value);
        $this->member->update(['two_fa_mode' => AuthenticationMode::Disabled->value]);

        $this->assertSame(__('common.enabled'), $this->cardStatus());
    }

    public function test_card_says_disabled_when_the_site_forces_two_factor_off(): void
    {
        $this->markMailServerTested();
        SecuritySetting::setValue('two_fa_mode', AuthenticationMode::Disabled->value);
        $this->member->update(['two_fa_mode' => AuthenticationMode::Always->value]);

        $this->assertSame(__('common.disabled'), $this->cardStatus());
    }

    public function test_card_follows_the_member_when_the_site_leaves_it_to_them(): void
    {
        $this->markMailServerTested();
        SecuritySetting::setValue('two_fa_mode', AuthenticationMode::UseProfileSetting->value);
        $this->member->update(['two_fa_mode' => AuthenticationMode::Always->value]);

        $this->assertSame(__('common.enabled'), $this->cardStatus());
    }

    private function markMailServerTested(): void
    {
        foreach (['mail_connection_tested', 'mail_send_tested', 'mail_receive_tested'] as $key) {
            SiteSetting::setValue($key, true);
        }
    }

    /**
     * Text of the status line in the two-factor card of the overview
     */
    private function cardStatus(): ?string
    {
        $html = $this->actingAs($this->member, 'member')
            ->get(route('admin.profile'))
            ->assertOk()
            ->getContent();

        $href = preg_quote(route('admin.profile.two-fa'), '/');
        // The card, not the sidebar link to the same screen
        if (! preg_match('/<a href="'.$href.'" class="block.*?<\/a>/s', $html, $card)) {
            return null;
        }

        return preg_match('/<\/i>([^<]+)<\/span>/', $card[0], $status) ? trim($status[1]) : null;
    }
}
