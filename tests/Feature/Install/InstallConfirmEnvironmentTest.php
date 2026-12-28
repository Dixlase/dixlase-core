<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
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

namespace Tests\Feature\Install;

use App\Support\Install\InstallRunLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The confirmation step shows the environment settings that were chosen.
 *
 * Advanced mode chooses the environment and debug mode by hand, but the
 * confirmation step listed neither, and neither mode showed the timezone
 * (dixlase-core#1376).
 */
class InstallConfirmEnvironmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        InstallRunLock::release();
        app()->setLocale('en');
    }

    protected function tearDown(): void
    {
        InstallRunLock::release();
        parent::tearDown();
    }

    public function test_advanced_mode_shows_the_environment_debug_mode_and_timezone(): void
    {
        $response = $this->withSession(['install_data' => $this->installData([
            'install_mode' => 1,
            'app_env' => 'staging',
            'app_debug' => true,
            'app_timezone' => 'Europe/Paris',
        ])])->get('/install/confirm');

        $response->assertOk();
        $response->assertSeeInOrder([
            __('install/step2.app_env').':', __('install/step2.app_env_options.staging'),
            __('install/step2.app_debug').':', __('install/common.enabled'),
            __('install/step2.timezone.label').':', 'Europe/Paris',
        ]);
    }

    public function test_easy_mode_shows_the_timezone(): void
    {
        $response = $this->withSession(['install_data' => $this->installData([
            'install_mode' => 0,
            'app_timezone' => 'Asia/Tokyo',
        ])])->get('/install/confirm');

        $response->assertOk();
        $response->assertSeeInOrder([__('install/step2.timezone.label').':', 'Asia/Tokyo']);
        // Easy mode lists the environment once, under the auto-configured items.
        $this->assertSame(1, substr_count($response->getContent(), __('install/step2.app_env').':'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function installData(array $overrides): array
    {
        return array_merge([
            'site_name' => 'Test Site',
            'admin_account_name' => 'admin',
            'admin_email' => 'admin@example.com',
            'admin_password' => 'password',
            'app_env' => 'production',
            'app_debug' => false,
            'app_url' => 'example.com',
            'admin_url' => 'admin-custom',
            'force_ssl' => false,
            'db_connection' => 'sqlite',
            'db_host' => null,
            'db_port' => null,
            'db_database' => 'database/database.sqlite',
            'db_username' => null,
            'db_password' => null,
            'preserve_data' => false,
        ], $overrides);
    }
}
