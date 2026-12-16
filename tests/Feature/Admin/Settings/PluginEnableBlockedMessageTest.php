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

namespace Tests\Feature\Admin\Settings;

use App\DTO\Plugin\HealthIssue;
use App\DTO\Plugin\HealthScoreResult;
use App\Enums\ExtensionSecurityLevel;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\PluginHealthStatus;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\CheckMenuAccess;
use App\Http\Middleware\CheckMenuEdit;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\Member;
use App\Models\Plugin;
use App\Models\SiteSetting;
use App\Services\Extension\ExtensionRescanService;
use App\Services\Plugin\PluginHealthScorer;
use App\Services\SecuritySettingsRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Mockery;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * When the admin panel refuses to enable a plugin, the message names the rule
 * that refused it — a required signature, or a health status above the
 * allowed level — and never claims a critical issue, which on its own does
 * not block activation (#1228).
 */
class PluginEnableBlockedMessageTest extends TestCase
{
    use BypassesRecentAuthentication;
    use RefreshDatabase;

    private Member $admin;

    private Plugin $plugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            CheckMenuAccess::class,
            CheckMenuEdit::class,
            EnsureEmailIsVerified::class,
        ]);

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';

        $adminTheme = config('themes.admin_theme', 'admin');
        View::addNamespace('admin', [resource_path("views/{$adminTheme}")]);

        SiteSetting::setValue('site_name', 'Test Site');
        SecuritySettingsRegistry::clearCache();

        $this->admin = Member::create([
            'account_name' => 'blockedmsgadmin',
            'display_name' => 'Blocked Message Admin',
            'email' => 'blocked-message@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => MemberStatus::Active,
        ]);

        // A database row only: the scan and the score are mocked below, so
        // nothing reads a plugin directory.
        $this->plugin = Plugin::create([
            'name' => 'BlockedMessageProbe',
            'package_name' => 'dixlase/blocked-message-probe',
            'directory' => 'BlockedMessageProbe',
            'namespace' => 'Plugins\\BlockedMessageProbe\\',
            'slug' => 'blocked-message-probe',
            'version' => '1.0.0',
            'author' => 'Test',
            'license' => 'GPL-3.0',
            'description' => 'Test plugin record',
            'installed_at' => now(),
            'enabled_at' => null,
        ]);

        $rescan = Mockery::mock(ExtensionRescanService::class);
        $rescan->shouldReceive('rescanPlugin')->andReturn([]);
        $this->app->instance(ExtensionRescanService::class, $rescan);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        parent::tearDown();
    }

    /**
     * Score the plugin as $result; the enable action itself is resolved by
     * the real scorer and resolver from the security settings.
     */
    private function scoreAs(HealthScoreResult $result): void
    {
        $scorer = Mockery::mock(PluginHealthScorer::class)->makePartial();
        $scorer->shouldReceive('needsRescan')->andReturn(false);
        $scorer->shouldReceive('calculate')->andReturn($result);
        $this->app->instance(PluginHealthScorer::class, $scorer);
    }

    private function enable(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin, 'member')
            ->from(route('admin.settings.plugins.index'))
            ->post(route('admin.settings.plugins.enable', $this->plugin->id));
    }

    public function test_unsigned_plugin_under_strict_is_refused_for_the_signature(): void
    {
        SecuritySettingsRegistry::set('extension_security_preset', 'strict');
        $this->scoreAs(new HealthScoreResult(
            score: 95,
            status: PluginHealthStatus::Healthy,
            issues: [new HealthIssue(type: 'signature_unsigned', severity: 'warning', description: '')],
            hasCriticalIssue: false,
        ));
        Artisan::shouldReceive('call')->with('dls:plugin:enable', Mockery::any())->never();

        $this->enable()
            ->assertRedirect()
            ->assertSessionHas('error', __('admin/settings/plugins/index.enable_action.blocked_reason.signature_required'));

        $this->assertNull($this->plugin->fresh()->enabled_at);
    }

    public function test_status_above_the_allowed_level_is_refused_for_the_health_level(): void
    {
        SecuritySettingsRegistry::set('extension_security_preset', 'balanced');
        SecuritySettingsRegistry::set('extension_require_signature', false);
        SecuritySettingsRegistry::set('extension_plugin_max_health_level', ExtensionSecurityLevel::Healthy->value);
        $this->scoreAs(new HealthScoreResult(
            score: 80,
            status: PluginHealthStatus::Advisory,
            issues: [],
            hasCriticalIssue: false,
        ));
        Artisan::shouldReceive('call')->with('dls:plugin:enable', Mockery::any())->never();

        $this->enable()
            ->assertRedirect()
            ->assertSessionHas('error', __('admin/settings/plugins/index.enable_action.blocked_reason.health_level_exceeded', [
                'status' => PluginHealthStatus::Advisory->label(),
            ]));
    }

    public function test_critical_issue_within_the_allowed_level_is_not_refused(): void
    {
        SecuritySettingsRegistry::set('extension_security_preset', 'development');
        $this->scoreAs(new HealthScoreResult(
            score: 30,
            status: PluginHealthStatus::NeedsAttention,
            issues: [],
            hasCriticalIssue: true,
        ));
        Artisan::shouldReceive('call')
            ->with('dls:plugin:enable', Mockery::any())
            ->once()
            ->andReturn(0);

        $this->enable()
            ->assertRedirect(route('admin.settings.plugins.index'))
            ->assertSessionMissing('error');
    }

    public function test_no_refusal_message_claims_a_critical_issue(): void
    {
        foreach (['en', 'ja'] as $locale) {
            $messages = [
                __('admin/settings/plugins/index.enable_action.blocked', [], $locale),
                __('admin/settings/plugins/index.enable_action.blocked_message', [], $locale),
                __('admin/settings/plugins/index.enable_action.blocked_reason.signature_required', [], $locale),
                __('admin/settings/plugins/index.enable_action.blocked_reason.health_level_exceeded', [], $locale),
            ];

            foreach ($messages as $message) {
                $this->assertStringNotContainsStringIgnoringCase('critical', $message);
                $this->assertStringNotContainsString('致命的', $message);
            }
        }
    }
}
