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

namespace Tests\Feature\Console\Commands;

use App\Enums\AuthenticationMode;
use App\Models\Member;
use App\Models\SecuritySetting;
use App\Services\TwoFa\TwoFaRecoveryCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class TwoFaRecoveryCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Regression: --force disable used to crash on the audit log call because
     * AuditService::log() was being invoked statically with named arguments.
     */
    public function test_disable_runs_without_audit_dispatch_error(): void
    {
        $member = Member::factory()->create();

        $this->artisan('security:two-fa-recovery', [
            'action' => 'disable',
            '--member' => $member->id,
            '--reason' => 'test',
            '--force' => true,
        ])->assertExitCode(0);
    }

    private function memberWithTwoFa(): Member
    {
        return Member::factory()->create(['two_fa_mode' => AuthenticationMode::Always->value]);
    }

    private function runFor(Member $member, string $action): string
    {
        $this->assertSame(0, Artisan::call('security:two-fa-recovery', [
            'action' => $action,
            '--member' => $member->id,
            '--reason' => 'test',
            '--force' => true,
        ]));

        return Artisan::output();
    }

    public function test_reset_codes_stores_the_codes_it_prints(): void
    {
        $member = $this->memberWithTwoFa();
        $service = app(TwoFaRecoveryCodeService::class);
        $before = $service->generate($member);

        $output = $this->runFor($member, 'reset-codes');

        preg_match_all('/\d{5}(?:-\d{5}){3}/', $output, $printed);
        $this->assertCount($service->getRemainingCount($member), $printed[0]);
        $this->assertNotEmpty($printed[0]);
        $this->assertTrue($service->validate($member, $printed[0][0]));
        $this->assertFalse($service->validate($member, $before[0]));
    }

    public function test_reset_codes_is_refused_when_two_factor_is_not_in_effect(): void
    {
        $member = Member::factory()->create(['two_fa_mode' => AuthenticationMode::Disabled->value]);

        $this->artisan('security:two-fa-recovery', [
            'action' => 'reset-codes',
            '--member' => $member->id,
            '--reason' => 'test',
            '--force' => true,
        ])->assertExitCode(1);

        $this->assertSame(0, $member->twoFaRecoveryCodes()->count());
    }

    public function test_reset_codes_follows_the_site_wide_setting(): void
    {
        SecuritySetting::setValue('two_fa_mode', (string) AuthenticationMode::Always->value);
        $member = Member::factory()->create(['two_fa_mode' => AuthenticationMode::Disabled->value]);

        $this->runFor($member, 'reset-codes');

        $this->assertGreaterThan(0, app(TwoFaRecoveryCodeService::class)->getRemainingCount($member));
    }

    public function test_disable_removes_the_codes_unless_the_site_still_requires_them(): void
    {
        $service = app(TwoFaRecoveryCodeService::class);

        $member = $this->memberWithTwoFa();
        $service->generate($member);
        $this->runFor($member, 'disable');
        $this->assertSame(0, $service->getRemainingCount($member));

        SecuritySetting::setValue('two_fa_mode', (string) AuthenticationMode::Always->value);
        $required = $this->memberWithTwoFa();
        $service->generate($required);
        $this->runFor($required, 'disable');
        $this->assertGreaterThan(0, $service->getRemainingCount($required));
    }

    public function test_status_and_list_count_the_unused_codes(): void
    {
        $member = $this->memberWithTwoFa();
        $codes = app(TwoFaRecoveryCodeService::class)->generate($member);
        app(TwoFaRecoveryCodeService::class)->validate($member, $codes[0]);
        $left = count($codes) - 1;

        $label = preg_quote(__('admin/command/two-fa-recovery.recovery_codes_remaining'), '/');
        $this->assertMatchesRegularExpression("/{$label}\s*\|\s*{$left}\s*\|/u", $this->runFor($member, 'status'));
        $this->assertMatchesRegularExpression("/\|\s*{$left}\s*\|\s*$/mu", $this->runFor($member, 'list'));

        Artisan::call('security:two-fa-recovery', ['action' => 'status']);
        $without = preg_quote(__('admin/command/two-fa-recovery.members_without_codes'), '/');
        $this->assertMatchesRegularExpression("/{$without}\s*\|\s*0\s*\|/u", Artisan::output());
    }
}
