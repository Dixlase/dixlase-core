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
 * The text under the database password field explains the field.
 *
 * It used to say "Database password is required." at all times, so a field
 * the Docker installer had already filled in looked like it still had a
 * validation error (dixlase-core#1373). The real "required" error comes
 * from validation and is not affected.
 */
class InstallDatabasePasswordHelpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        InstallRunLock::release();
    }

    protected function tearDown(): void
    {
        InstallRunLock::release();
        parent::tearDown();
    }

    public function test_the_password_field_shows_an_explanation_not_an_error(): void
    {
        $response = $this->withSession(['install_data' => [
            'install_mode' => 1,
            'site_name' => 'Test Site',
            'admin_account_name' => 'admin',
            'admin_email' => 'admin@example.com',
            'admin_password' => 'password',
            'app_env' => 'production',
            'app_url' => 'https://example.com',
            'admin_url' => 'admin-custom',
            'app_timezone' => 'UTC',
            'force_ssl' => true,
        ]])->get('/install/database');

        $response->assertOk();
        $response->assertSee(__('install/step3.db_password_help'));
        $response->assertDontSee('Database password is required.');
    }
}
