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

namespace Tests\Feature\Admin\Settings\Systems;

use App\Enums\AdminMode;
use App\Enums\MemberRole;
use App\Helpers\AdminModeHelper;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\BackupRecord;
use App\Models\Member;
use App\Models\SiteSetting;
use App\Services\DatabaseCleanupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BypassesRecentAuthentication;
use Tests\TestCase;

/**
 * The database cleanup removed rows its descriptions say it keeps (#1468):
 * the recovery-code condition named a table that does not exist, and the
 * backup-record condition was never implemented, so both deleted every old
 * row. The Clean Up All form sent all_days, which the request did not accept.
 */
class DatabaseCleanupConditionsTest extends TestCase
{
    use BypassesRecentAuthentication;
    use RefreshDatabase;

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
    }

    protected function tearDown(): void
    {
        AdminModeHelper::clearCache();
        putenv('INSTALLED=false');
        unset($_ENV['INSTALLED']);

        parent::tearDown();
    }

    public function test_old_recovery_codes_that_still_work_are_kept(): void
    {
        $member = Member::factory()->create(['role' => MemberRole::ADMIN]);
        $old = now()->subDays(200);

        $working = $this->recoveryCode($member, $old, usedAt: null, disabled: false);
        $used = $this->recoveryCode($member, $old, usedAt: now()->subDays(150), disabled: false);
        $disabled = $this->recoveryCode($member, $old, usedAt: null, disabled: true);
        $recentUsed = $this->recoveryCode($member, now()->subDays(10), usedAt: now()->subDays(5), disabled: false);

        $result = app(DatabaseCleanupService::class)->cleanup('recovery_codes', 90, true);

        $this->assertTrue($result['success'], $result['message']);
        $this->assertSame(2, $result['count']);
        $this->assertDatabaseHas('members_two_fa_recovery_codes', ['id' => $working]);
        $this->assertDatabaseHas('members_two_fa_recovery_codes', ['id' => $recentUsed]);
        $this->assertDatabaseMissing('members_two_fa_recovery_codes', ['id' => $used]);
        $this->assertDatabaseMissing('members_two_fa_recovery_codes', ['id' => $disabled]);
    }

    public function test_old_backup_records_are_removed_only_when_expired_or_deleted(): void
    {
        $old = now()->subDays(400);

        $completed = $this->backupRecord(BackupRecord::STATUS_COMPLETED, $old);
        $expired = $this->backupRecord(BackupRecord::STATUS_EXPIRED, $old);
        $deleted = $this->backupRecord(BackupRecord::STATUS_DELETED, $old);
        $recentExpired = $this->backupRecord(BackupRecord::STATUS_EXPIRED, now()->subDays(10));

        $result = app(DatabaseCleanupService::class)->cleanup('backup_records', 365, true);

        $this->assertTrue($result['success'], $result['message']);
        $this->assertSame(2, $result['count']);
        $this->assertDatabaseHas('backup_records', ['id' => $completed]);
        $this->assertDatabaseHas('backup_records', ['id' => $recentExpired]);
        $this->assertDatabaseMissing('backup_records', ['id' => $expired]);
        $this->assertDatabaseMissing('backup_records', ['id' => $deleted]);
    }

    public function test_the_clean_up_all_form_runs_with_all_days(): void
    {
        $this->useAdvancedMode();
        $member = Member::factory()->create([
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => 1,
        ]);
        $old = $this->recoveryCode($member, now()->subDays(200), usedAt: now()->subDays(150), disabled: false);

        $this->actingAs($member, 'member')
            ->post(route('admin.settings.systems.database.cleanup'), ['type' => 'all', 'all_days' => 30])
            ->assertRedirect(route('admin.settings.systems.database'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('members_two_fa_recovery_codes', ['id' => $old]);
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function invalidAllDays(): array
    {
        return ['missing' => [null], 'negative' => [-30], 'too large' => [366]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidAllDays')]
    public function test_the_clean_up_all_form_validates_all_days(mixed $allDays): void
    {
        $this->useAdvancedMode();
        $member = Member::factory()->create([
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => 1,
        ]);
        $working = $this->recoveryCode($member, now()->subDays(200), usedAt: null, disabled: false);
        $used = $this->recoveryCode($member, now()->subDays(200), usedAt: now()->subDays(150), disabled: false);

        $payload = ['type' => 'all'] + ($allDays === null ? [] : ['all_days' => $allDays]);

        $this->actingAs($member, 'member')
            ->post(route('admin.settings.systems.database.cleanup'), $payload)
            ->assertSessionHasErrors('all_days');

        $this->assertDatabaseHas('members_two_fa_recovery_codes', ['id' => $working]);
        $this->assertDatabaseHas('members_two_fa_recovery_codes', ['id' => $used]);
    }

    /**
     * The database screen is hidden in simple mode, which refuses its POST
     */
    private function useAdvancedMode(): void
    {
        SiteSetting::setValue('admin_mode', (string) AdminMode::Advanced->value);
        AdminModeHelper::clearCache();
    }

    private function recoveryCode(Member $member, \DateTimeInterface $created, ?\DateTimeInterface $usedAt, bool $disabled): int
    {
        return (int) DB::table('members_two_fa_recovery_codes')->insertGetId([
            'member_id' => $member->getKey(),
            'code' => bin2hex(random_bytes(8)),
            'used_at' => $usedAt,
            'disabled' => $disabled,
            'created_at' => $created,
            'updated_at' => $created,
        ]);
    }

    private function backupRecord(string $status, \DateTimeInterface $created): int
    {
        return (int) DB::table('backup_records')->insertGetId([
            'plugin_slug' => 'core',
            'type' => 'manual',
            'targets' => json_encode(['database']),
            'file_path' => 'backups/fixture.zip',
            'file_name' => 'fixture.zip',
            'file_size' => 1,
            'status' => $status,
            'created_at' => $created,
            'updated_at' => $created,
        ]);
    }
}
