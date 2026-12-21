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

use App\Enums\MemberRole;
use App\Http\Middleware\CheckInstallationReady;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Models\BackupRecord;
use App\Models\CoreVersionHistory;
use App\Models\Member;
use App\Services\Backup\BackupVersionCheck;
use App\Services\Backup\CoreBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * #1322: a restore that would leave the database and the core source on
 * different core versions says so before it is confirmed.
 */
class BackupVersionWarningTest extends TestCase
{
    use RefreshDatabase;

    private string $versionDir;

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

        // The version of the site, without touching the tracked VERSION file
        $this->versionDir = storage_path('framework/testing/version-'.uniqid());
        File::ensureDirectoryExists($this->versionDir);
        File::put($this->versionDir.'/VERSION', "0.3.5\n");
        config(['core_update.version_base_path' => $this->versionDir]);

        $this->actingAs(Member::factory()->create([
            'account_name' => 'superadminx',
            'email' => 'superadmin@example.com',
            'email_verified_at' => now(),
            'role' => MemberRole::SUPER_ADMIN,
            'status' => 1,
        ]), 'member');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->versionDir);
        putenv('INSTALLED=false');
        unset($_ENV['INSTALLED']);

        parent::tearDown();
    }

    /**
     * @param  string[]  $targets
     */
    private function backup(array $targets, ?string $version): BackupRecord
    {
        return BackupRecord::create([
            'plugin_slug' => 'core',
            'type' => BackupRecord::TYPE_DATABASE,
            'targets' => $targets,
            'file_path' => '/nonexistent/backup.zip',
            'file_name' => 'backup.zip',
            'file_size' => 100,
            'is_encrypted' => false,
            'verification_status' => BackupRecord::VERIFICATION_UNCHECKED,
            'status' => BackupRecord::STATUS_COMPLETED,
            'metadata' => $version === null ? [] : [BackupVersionCheck::METADATA_KEY => $version],
        ]);
    }

    private function warning(string $version): string
    {
        return __('admin/settings/systems/backup/index.restore_modal.version_warning', ['backup' => $version, 'site' => '0.3.5']);
    }

    public function test_a_new_backup_records_the_core_version(): void
    {
        $dir = 'storage/framework/testing/custom-'.uniqid();
        config(['custom.custom_files_dir' => $dir]);
        $result = app(CoreBackupService::class)->backup(['custom']);
        $this->assertTrue($result->success, (string) $result->error);
        @unlink((string) $result->filePath);

        $this->assertSame('0.3.5', BackupRecord::findOrFail($result->backupRecordId)->getMetadataValue('core_version'));
    }

    public function test_the_confirmation_warns_about_a_database_from_another_version(): void
    {
        $this->backup(['database'], '0.2.18');

        $this->get(route('admin.settings.systems.backup.index'))
            ->assertOk()
            ->assertSee($this->warning('0.2.18'));
    }

    public function test_no_warning_when_the_restore_keeps_schema_and_code_together(): void
    {
        $check = app(BackupVersionCheck::class);

        $this->assertNull($check->mismatch($this->backup(['database'], '0.3.5')), 'same version');
        $this->assertNull($check->mismatch($this->backup(['media'], '0.2.18')), 'neither schema nor code');

        $both = $this->backup(['database', 'core_source'], '0.2.18');
        $this->assertNull($check->mismatch($both), 'both halves');
        $this->assertSame(
            ['backup' => '0.2.18', 'site' => '0.3.5'],
            $check->mismatch($both, ['core_source']),
            'one half chosen on the command line',
        );
    }

    public function test_an_older_backup_takes_its_version_from_the_history(): void
    {
        CoreVersionHistory::create(['new_version' => '0.2.18', 'installation_method' => 'install', 'applied_at' => now()->subDays(10)]);
        CoreVersionHistory::create(['old_version' => '0.2.18', 'new_version' => '0.3.5', 'installation_method' => 'update', 'applied_at' => now()->subDay()]);
        $backup = $this->backup(['database'], null);
        $backup->forceFill(['created_at' => now()->subDays(5)])->save();

        $this->assertSame('0.2.18', app(BackupVersionCheck::class)->versionOf($backup));

        $this->get(route('admin.settings.systems.backup.show', $backup))
            ->assertOk()
            ->assertSee('v0.2.18');
    }

    public function test_the_command_warns_before_it_asks(): void
    {
        $backup = $this->backup(['database'], '0.2.18');

        $this->artisan('dls:backup:restore', ['id' => $backup->id])
            ->expectsOutputToContain('taken on v0.2.18, but this site runs v0.3.5')
            ->expectsConfirmation('Continue with restore?', 'no')
            ->assertSuccessful();
    }
}
