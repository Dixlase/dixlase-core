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

namespace Tests\Feature\Admin\Settings\Security;

use App\Enums\AdminMode;
use App\Enums\CspBlocklistAction;
use App\Enums\CspMode;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Helpers\AdminModeHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\SecuritySetting;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * The embed service switches on the CSP settings screen (#1206)
 */
class CspEmbedServiceSettingsTest extends TestCase
{
    use BypassesRecentAuthentication;
    use RefreshDatabase;

    private Member $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([CheckInstallationReady::class, EnsureEmailIsVerified::class]);

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';

        SiteSetting::setValue('site_name', 'Test Site');
        SiteSetting::setValue('admin_mode', (string) AdminMode::Advanced->value);
        AdminModeHelper::clearCache();

        $this->admin = Member::create([
            'account_name' => 'testadmin',
            'display_name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
        ]);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';

        parent::tearDown();
    }

    public function test_the_screen_shows_a_switch_per_service(): void
    {
        $response = $this->actingAs($this->admin, 'member')
            ->get(route('admin.settings.security.csp'));

        $response->assertOk();
        foreach (['csp_embed_youtube', 'csp_embed_x', 'csp_embed_google_maps_api', 'csp_embed_google_maps', 'csp_embed_google_fonts', 'csp_embed_google_docs', 'csp_embed_instagram', 'csp_embed_facebook_page'] as $name) {
            $response->assertSee('name="'.$name.'"', false);
        }
        $response->assertSee(__('admin/settings/security/csp.embed_service_x_help'));
        $response->assertSee(__('admin/settings/security/csp.embed_service_youtube'));
    }

    public function test_saving_stores_each_switch(): void
    {
        $this->actingAs($this->admin, 'member')
            ->post(route('admin.settings.security.csp.update'), [
                'csp_enabled' => '1',
                'csp_mode' => (string) CspMode::Standard->value,
                'csp_blocklist_action' => (string) CspBlocklistAction::Warn->value,
                'csp_embed_youtube' => '0',
                'csp_embed_x' => '1',
                'csp_embed_google_maps_api' => '0',
                'csp_embed_google_maps' => '0',
                'csp_embed_google_fonts' => '1',
                'csp_embed_google_docs' => '0',
                'csp_embed_instagram' => '1',
                'csp_embed_facebook_page' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertFalse((bool) SecuritySetting::get('csp_embed_youtube'));
        $this->assertFalse((bool) SecuritySetting::get('csp_embed_google_docs'));
        $this->assertTrue((bool) SecuritySetting::get('csp_embed_instagram'));
        $this->assertTrue((bool) SecuritySetting::get('csp_embed_facebook_page'));
        $this->assertTrue((bool) SecuritySetting::get('csp_embed_x'));
        $this->assertFalse((bool) SecuritySetting::get('csp_embed_google_maps_api'));
        $this->assertFalse((bool) SecuritySetting::get('csp_embed_google_maps'));
        $this->assertTrue((bool) SecuritySetting::get('csp_embed_google_fonts'));
    }
}
