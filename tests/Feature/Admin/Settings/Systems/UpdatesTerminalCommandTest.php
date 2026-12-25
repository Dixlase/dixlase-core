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

namespace Tests\Feature\Admin\Settings\Systems;

use App\Enums\AdminMode;
use App\Enums\MemberRole;
use App\Helpers\AdminModeHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\CheckMenuAccess;
use App\Http\Middleware\CheckMenuEdit;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\CoreRelease;
use App\Models\Member;
use App\Models\SiteSetting;
use App\Services\SecuritySettingsRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * The "Or run from a terminal" box on the Updates screen shows a command
 * that works on this site (#1355).
 *
 * It used to print one development container's name on every site, and
 * told the operator to run composer and npm afterwards, which a release no
 * longer needs.
 */
class UpdatesTerminalCommandTest extends TestCase
{
    use RefreshDatabase;

    private mixed $serverInstalled;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            CheckInstallationReady::class,
            CheckMenuAccess::class,
            CheckMenuEdit::class,
            ContentSecurityPolicy::class,
            EnsureEmailIsVerified::class,
        ]);

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        $this->serverInstalled = $_SERVER['INSTALLED'] ?? null;
        $_SERVER['INSTALLED'] = 'true';

        $adminTheme = config('themes.admin_theme', 'admin');
        View::addNamespace('admin', [resource_path("views/{$adminTheme}")]);

        // The box is hidden in simple mode, and shown only while a core
        // update is available. Opening the screen must not check GitHub.
        SiteSetting::setValue('admin_mode', (string) AdminMode::Advanced->value);
        AdminModeHelper::clearCache();
        SecuritySettingsRegistry::set('extension_update_check_interval', 0);
        Http::preventStrayRequests();
        CoreRelease::singleton()->update(['available_version' => '99.0.0']);
    }

    protected function tearDown(): void
    {
        SiteSetting::query()->where('name', 'admin_mode')->delete();
        AdminModeHelper::clearCache();
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        if ($this->serverInstalled === null) {
            unset($_SERVER['INSTALLED']);
        } else {
            $_SERVER['INSTALLED'] = $this->serverInstalled;
        }

        parent::tearDown();
    }

    private function openUpdates(): \Illuminate\Testing\TestResponse
    {
        $superAdmin = Member::factory()->create([
            'account_name' => 'superadminx',
            'email' => 'superadmin@example.com',
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => 1,
        ]);

        return $this->actingAs($superAdmin, 'member')
            ->get(route('admin.settings.systems.updates.index'))
            ->assertOk()
            ->assertSee(__('admin/settings/systems/updates.core.cli_alternative_heading'));
    }

    public function test_a_docker_installer_site_is_shown_the_compose_command(): void
    {
        config(['dixlase.install_method' => 'docker']);

        $this->openUpdates()
            ->assertSee('docker compose exec dixlase.test php artisan dls:core:update')
            ->assertSee(__('admin/settings/systems/updates.core.cli_where_docker'));
    }

    public function test_any_other_site_is_shown_the_plain_artisan_command(): void
    {
        config(['dixlase.install_method' => null]);

        $this->openUpdates()
            ->assertSee('<code x-ref="cmd" class="flex-1 font-mono text-xs bg-gray-900 text-gray-100 px-3 py-2 rounded select-all">php artisan dls:core:update</code>', false)
            ->assertSee(__('admin/settings/systems/updates.core.cli_where'))
            ->assertDontSee('docker compose exec');
    }

    public function test_no_site_is_shown_a_fixed_container_or_composer_and_npm_steps(): void
    {
        foreach (['docker', 'oneliner', null] as $method) {
            config(['dixlase.install_method' => $method]);

            $this->openUpdates()
                ->assertDontSee('dixlase-dev-app')
                ->assertDontSee('composer install')
                ->assertDontSee('npm run build');

            Member::query()->delete();
        }
    }
}
