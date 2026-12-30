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

namespace Tests\Feature\Console;

use App\Actions\Settings\MaintenanceSettings;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\SiteSetting;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The dls:maintenance:on / off / status commands (#1416).
 */
class MaintenanceCommandsTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array<string, string>> */
    private array $envWrites = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([\App\Http\Middleware\CheckInstallationReady::class]);
        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        // Never write the real .env
        $this->app->instance(MaintenanceSettings::class, new MaintenanceSettings(function (array $values): void {
            $this->envWrites[] = $values;
        }));

        $this->member('owner', MemberRole::SUPER_ADMIN);
    }

    protected function tearDown(): void
    {
        putenv('INSTALLED=false');
        $_ENV['INSTALLED'] = 'false';
        unset($_SERVER['INSTALLED']);
        parent::tearDown();
    }

    public function test_on_shows_the_maintenance_page_to_visitors_and_off_lifts_it(): void
    {
        $this->assertSame(0, Artisan::call('dls:maintenance:on', ['--message' => 'Back soon', '--as' => 'owner']));

        $this->get('/')->assertStatus(503)->assertSee('Back soon');
        $this->assertSame([['maintenance_mode' => 'true']], $this->envWrites);
        $this->assertGreaterThan(0, AuditLog::count());

        $this->assertSame(0, Artisan::call('dls:maintenance:off', ['--as' => 'owner']));
        $this->assertNotEquals(503, $this->get('/')->getStatusCode());
        // The message is kept for next time
        $this->assertSame('Back soon', SiteSetting::getValue('maintenance_message'));
    }

    public function test_until_schedules_the_automatic_release(): void
    {
        $this->assertSame(0, Artisan::call('dls:maintenance:on', ['--until' => now('Asia/Tokyo')->addHour()->format('Y-m-d H:i'), '--as' => 'owner', '--json' => true]));
        $state = json_decode(Artisan::output(), true);

        $this->assertTrue($state['maintenance_mode']);
        $this->assertTrue($state['auto_release']);
        $this->assertNotNull($state['release_at']);

        $this->assertSame(0, Artisan::call('dls:maintenance:off', ['--as' => 'owner', '--json' => true]));
        $state = json_decode(Artisan::output(), true);
        $this->assertFalse($state['maintenance_mode']);
        $this->assertFalse($state['auto_release']);
        $this->assertNull($state['release_at']);
    }

    public function test_until_is_read_in_the_display_timezone_and_stored_in_utc(): void
    {
        SiteSetting::setValue('display_timezone', 'Asia/Tokyo');
        $this->travelTo(CarbonImmutable::parse('2027-01-05 00:00:00', 'UTC'));

        try {
            // A bare wall clock is the site's clock, as on the settings screen
            $this->assertSame(0, Artisan::call('dls:maintenance:on', ['--until' => '2027-01-05 18:00', '--as' => 'owner', '--json' => true]));
            $this->assertSame('2027-01-05 09:00:00', json_decode(Artisan::output(), true)['release_at']);

            // An explicit offset wins over the display timezone
            $this->assertSame(0, Artisan::call('dls:maintenance:on', ['--until' => '2027-01-05T12:00:00+00:00', '--as' => 'owner', '--json' => true]));
            $this->assertSame('2027-01-05 12:00:00', json_decode(Artisan::output(), true)['release_at']);

            // The text output reads back on the site's clock
            Artisan::call('dls:maintenance:status');
            $this->assertStringContainsString('2027-01-05 21:00 (Asia/Tokyo)', Artisan::output());

            // 08:00 in Tokyo is 23:00 UTC the day before: already past
            $this->assertSame(1, Artisan::call('dls:maintenance:on', ['--until' => '2027-01-05 08:00', '--as' => 'owner']));
        } finally {
            $this->travelBack();
        }
    }

    public function test_status_reports_the_current_state(): void
    {
        SiteSetting::setValue('maintenance_mode', '1');
        SiteSetting::setValue('maintenance_message', 'Upgrading');

        Artisan::call('dls:maintenance:status', ['--json' => true]);
        $state = json_decode(Artisan::output(), true);

        $this->assertTrue($state['maintenance_mode']);
        $this->assertSame('Upgrading', $state['message']);
    }

    public function test_bad_input_and_members_without_permission_change_nothing(): void
    {
        $this->member('writer', MemberRole::CONTRIBUTOR);

        $this->assertSame(1, Artisan::call('dls:maintenance:on', []));
        $this->assertSame(1, Artisan::call('dls:maintenance:on', ['--as' => 'writer']));
        $this->assertSame(1, Artisan::call('dls:maintenance:on', ['--until' => 'not a date', '--as' => 'owner']));
        $this->assertSame(1, Artisan::call('dls:maintenance:on', ['--until' => now('Asia/Tokyo')->subHour()->format('Y-m-d H:i'), '--as' => 'owner']));
        $this->assertSame(1, Artisan::call('dls:maintenance:on', ['--site' => 'no-such-site', '--as' => 'owner']));

        $this->assertNotSame('1', (string) SiteSetting::getValue('maintenance_mode'));
        $this->assertSame([], $this->envWrites);
    }

    private function member(string $name, MemberRole $role): Member
    {
        return Member::create([
            'account_name' => $name,
            'display_name' => ucfirst($name),
            'email' => $name.'@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => $role,
            'status' => MemberStatus::Active,
        ]);
    }
}
