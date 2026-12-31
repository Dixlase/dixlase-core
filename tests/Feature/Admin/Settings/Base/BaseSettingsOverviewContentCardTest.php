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

namespace Tests\Feature\Admin\Settings\Base;

use App\Enums\AdminMode;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Helpers\AdminModeHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\SecuritySetting;
use App\Models\SiteSetting;
use App\Services\FrontPageRevisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * The base settings overview has a card for Content settings
 */
class BaseSettingsOverviewContentCardTest extends TestCase
{
    use RefreshDatabase;

    private Member $superAdmin;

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

        View::addNamespace('admin', [resource_path('views/'.config('themes.admin_theme', 'admin'))]);

        $this->superAdmin = Member::create([
            'account_name' => 'superadmin',
            'display_name' => 'Super Admin',
            'email' => 'super@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
            'two_fa_mode' => 0,
        ]);

        SecuritySetting::setValue('two_fa_mode', 0);
        SiteSetting::setValue(FrontPageRevisionService::SETTING_KEY_RETENTION, '30');
    }

    protected function tearDown(): void
    {
        AdminModeHelper::clearCache();
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    public function test_advanced_mode_links_the_card_and_shows_the_retention_count(): void
    {
        SiteSetting::setValue('admin_mode', (string) AdminMode::Advanced->value);
        AdminModeHelper::clearCache();

        $this->actingAs($this->superAdmin, 'member')
            ->get(route('admin.settings.base.index'))
            ->assertOk()
            ->assertSee(__('admin/settings/base/index.nav.content'))
            ->assertSee(__('admin/settings/base/index.revision_retention', ['count' => 30]))
            ->assertSee('href="'.route('admin.settings.base.content').'"', false);
    }

    public function test_simple_mode_shows_the_card_without_a_link(): void
    {
        SiteSetting::setValue('admin_mode', (string) AdminMode::Simple->value);
        AdminModeHelper::clearCache();

        $this->actingAs($this->superAdmin, 'member')
            ->get(route('admin.settings.base.index'))
            ->assertOk()
            ->assertSee(__('admin/settings/base/index.nav.content'))
            ->assertSee(__('admin/settings/base/index.revision_retention', ['count' => 30]))
            ->assertSee(__('admin/settings/base/index.auto_configured'))
            ->assertDontSee('href="'.route('admin.settings.base.content').'"', false);
    }

    public function test_zero_says_revisions_are_off(): void
    {
        SiteSetting::setValue(FrontPageRevisionService::SETTING_KEY_RETENTION, '0');
        SiteSetting::setValue('admin_mode', (string) AdminMode::Advanced->value);
        AdminModeHelper::clearCache();

        $this->actingAs($this->superAdmin, 'member')
            ->get(route('admin.settings.base.index'))
            ->assertOk()
            ->assertSee(__('admin/settings/base/index.revision_disabled'));
    }
}
