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

declare(strict_types=1);

namespace Tests\Feature\Admin\Settings\Systems;

use App\Contracts\Backup\BackupServiceInterface;
use App\Contracts\Backup\RestoreServiceInterface;
use App\Enums\MemberRole;
use App\Http\Controllers\Admin\Settings\Systems\AdminSystemBackupController;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\AuditLog;
use App\Models\BackupRecord;
use App\Models\Member;
use App\Services\Backup\AdminBackupRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * #1323: "New Backup" hands the work to a detached process, and the list
 * shows that it runs and how it ended.
 */
class BackupBackgroundRunTest extends TestCase
{
    use RefreshDatabase;

    /** Commands the controller would have run */
    public static array $spawned = [];

    public static ?string $phpBinary = '/usr/bin/php';

    private Member $member;

    private string $statePath;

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

        // The admin view namespace is registered at boot only on an installed site
        View::addNamespace('admin', [resource_path('views/'.config('themes.admin_theme', 'admin'))]);
        $this->withoutVite();

        config(['custom.custom_files_dir' => 'storage/framework/testing/custom-'.uniqid()]);

        self::$spawned = [];
        self::$phpBinary = '/usr/bin/php';

        $this->statePath = storage_path('framework/testing/admin-run-'.uniqid().'.json');
        $path = $this->statePath;
        $this->app->bind(AdminBackupRun::class, fn () => new class($path) extends AdminBackupRun
        {
            public function __construct(private string $path) {}

            protected function statePath(): string
            {
                return $this->path;
            }
        });
        $this->app->bind(AdminSystemBackupController::class, fn ($app) => new class($app->make(BackupServiceInterface::class), $app->make(RestoreServiceInterface::class)) extends AdminSystemBackupController
        {
            protected function backgroundPhpBinary(): ?string
            {
                return BackupBackgroundRunTest::$phpBinary;
            }

            protected function spawnDetachedProcess(string $command): void
            {
                BackupBackgroundRunTest::$spawned[] = $command;
            }
        });

        $this->member = Member::factory()->create([
            'account_name' => 'superadminx',
            'email' => 'superadmin@example.com',
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => 1,
        ]);
        $this->actingAs($this->member, 'member');
    }

    protected function tearDown(): void
    {
        @unlink($this->statePath);
        foreach (BackupRecord::query()->pluck('file_path') as $file) {
            @unlink((string) $file);
        }
        putenv('INSTALLED=false');
        unset($_ENV['INSTALLED']);

        parent::tearDown();
    }

    private function create(): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('admin.settings.systems.backup.create'), ['targets' => ['custom'], 'retention_days' => 7]);
    }

    private function list(): \Illuminate\Testing\TestResponse
    {
        return $this->get(route('admin.settings.systems.backup.index'))->assertOk();
    }

    private function writeState(array $state): void
    {
        file_put_contents($this->statePath, json_encode($state));
    }

    public function test_a_backup_is_handed_to_a_detached_process_and_the_list_says_so(): void
    {
        $this->create()->assertRedirect(route('admin.settings.systems.backup.index'));

        $this->assertSame(0, BackupRecord::count());
        $this->assertCount(1, self::$spawned);
        foreach (['dls:backup:create', '--admin-run', '--targets=custom', '--retention=7', '--applied-by='.$this->member->id] as $part) {
            $this->assertStringContainsString($part, self::$spawned[0]);
        }

        $this->list()
            ->assertSee(__('admin/settings/systems/backup/index.run.title'))
            ->assertHeader('Refresh', '5');
    }

    public function test_only_one_backup_runs_at_a_time(): void
    {
        $this->create();
        $this->create()->assertSessionHas('warning', __('admin/settings/systems/backup/index.run.already_running'));

        $this->assertCount(1, self::$spawned);
    }

    public function test_the_list_shows_the_result_once(): void
    {
        $this->create();
        $this->artisan('dls:backup:create', ['--targets' => 'custom', '--admin-run' => true, '--applied-by' => $this->member->id])->assertSuccessful();

        $this->assertSame(1, BackupRecord::count());
        $prefix = \Illuminate\Support\Str::before(__('admin/settings/systems/backup/index.flash.create_success'), ':size');
        $this->list()->assertSee($prefix)->assertHeaderMissing('Refresh');
        $this->list()->assertDontSee($prefix);
    }

    public function test_the_detached_backup_is_audited_as_the_member_who_started_it(): void
    {
        auth('member')->logout();
        $this->artisan('dls:backup:create', ['--targets' => 'custom', '--admin-run' => true, '--applied-by' => $this->member->id])->assertSuccessful();

        $log = AuditLog::where('action', AuditLog::ACTION_BACKUP_CREATED)->sole();
        $this->assertSame($this->member->id, (int) $log->actor_id);
    }

    public function test_a_process_that_died_is_reported_and_does_not_block_the_next(): void
    {
        $this->writeState(['status' => 'running', 'pid' => 0, 'started_at' => time(), 'targets' => ['custom']]);
        $this->list()->assertSee(__('admin/settings/systems/backup/index.run.lost'));

        $this->writeState(['status' => 'starting', 'started_at' => time() - 120, 'targets' => ['custom']]);
        $this->create();
        $this->assertCount(1, self::$spawned);
    }

    public function test_without_a_php_cli_the_backup_is_created_in_the_request(): void
    {
        self::$phpBinary = null;

        $this->create()->assertSessionHas('success');

        $this->assertSame([], self::$spawned);
        $this->assertSame(1, BackupRecord::count());
    }
}
