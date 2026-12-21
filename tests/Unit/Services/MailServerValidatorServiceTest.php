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

namespace Tests\Unit\Services;

use App\Services\MailServerValidatorService;
use Tests\TestCase;

/**
 * env() is null outside the config files once `config:cache` has run, so the
 * check has to read the configuration.
 */
class MailServerValidatorServiceTest extends TestCase
{
    private const SETTINGS = [
        'mail_mailer' => 'smtp',
        'mail_host' => 'smtp.example.test',
        'mail_port' => '587',
        'mail_from_address' => 'noreply@example.test',
    ];

    public function test_it_is_configured_from_the_configuration_alone(): void
    {
        config(['mail.environment' => self::SETTINGS]);

        $this->assertTrue(MailServerValidatorService::isMailServerConfigured());
    }

    public function test_each_required_setting_is_needed(): void
    {
        foreach (array_keys(self::SETTINGS) as $missing) {
            config(['mail.environment' => [...self::SETTINGS, $missing => null]]);

            $this->assertFalse(MailServerValidatorService::isMailServerConfigured(), $missing);
        }
    }

    public function test_the_configuration_carries_the_environment_without_defaults(): void
    {
        $file = file_get_contents(config_path('mail.php'));

        foreach (['MAILER', 'HOST', 'PORT', 'USERNAME', 'PASSWORD', 'ENCRYPTION', 'FROM_ADDRESS'] as $name) {
            $this->assertStringContainsString("'mail_".strtolower($name)."' => env('MAIL_{$name}'),", $file);
        }
    }
}
