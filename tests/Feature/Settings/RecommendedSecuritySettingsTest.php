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

namespace Tests\Feature\Settings;

use App\Contracts\Repositories\SecuritySettingRepositoryInterface;
use App\Http\Requests\Admin\Settings\Security\AdminSecurityTwoFaUpdateRequest;
use App\Models\GlobalSetting;
use App\Services\AdminModeAutoConfigService;
use App\Services\Site\SettingDefinitionRegistry;
use App\Settings\RecommendedSecuritySettings;
use Database\Seeders\SecuritySettingsTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A fresh install starts in simple mode, so the installer's seeded values,
 * the values simple mode writes and the definitions' defaults must be one
 * set: the one RecommendedSecuritySettings defines.
 */
class RecommendedSecuritySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeder_writes_the_recommended_values(): void
    {
        $this->seed(SecuritySettingsTableSeeder::class);

        $seeded = 0;
        foreach (RecommendedSecuritySettings::all() as $key => $value) {
            $stored = GlobalSetting::query()->where('name', $key)->value('value');
            if ($stored === null) {
                continue;
            }
            $seeded++;
            $this->assertSame($value, (string) $stored, "Seeder disagrees on [{$key}]");
        }

        // Everything but the keys the seeder leaves to the definitions' defaults.
        $this->assertGreaterThanOrEqual(count(RecommendedSecuritySettings::all()) - 1, $seeded);
    }

    public function test_simple_mode_writes_the_recommended_values(): void
    {
        $results = app(AdminModeAutoConfigService::class)->applyAll();
        $repository = app(SecuritySettingRepositoryInterface::class);

        foreach (array_keys(RecommendedSecuritySettings::byMenu()) as $menuKey) {
            $this->assertTrue($results[$menuKey] ?? false, "Simple mode does not configure [{$menuKey}]");
        }

        foreach (RecommendedSecuritySettings::all() as $key => $value) {
            $this->assertSame($value, (string) $repository->get($key), "Simple mode disagrees on [{$key}]");
        }
    }

    public function test_the_definitions_default_to_the_recommended_values(): void
    {
        $registry = app(SettingDefinitionRegistry::class);

        foreach (RecommendedSecuritySettings::all() as $key => $value) {
            $definition = $registry->get($key);
            $this->assertNotNull($definition, "No definition for [{$key}]");

            $default = is_bool($definition->default)
                ? ($definition->default ? '1' : '0')
                : (string) $definition->default;
            $this->assertSame($value, $default, "Definition default disagrees on [{$key}]");
        }
    }

    public function test_the_recovery_code_interval_is_a_day_in_hours(): void
    {
        $rules = (new AdminSecurityTwoFaUpdateRequest())->rules()['two_fa_recovery_code_regenerate_interval'];

        $this->assertContains('min:1', $rules);
        $this->assertContains('max:168', $rules);
        $this->assertSame(24, RecommendedSecuritySettings::int('two_fa_recovery_code_regenerate_interval'));
    }

    public function test_blocklist_checking_has_categories_to_check(): void
    {
        $this->assertTrue(RecommendedSecuritySettings::bool('csp_blocklist_check_enabled'));
        $this->assertNotSame('', RecommendedSecuritySettings::value('csp_blocklist_enabled_categories'));
    }

    public function test_an_unknown_key_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        RecommendedSecuritySettings::value('no_such_setting');
    }
}
