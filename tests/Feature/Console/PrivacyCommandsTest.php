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

use App\Contracts\PluginIntegration\PrivacyDataProviderInterface;
use App\DTO\PluginPrivacy\UserDataDeletionDTO;
use App\DTO\PluginPrivacy\UserDataExportDTO;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\PluginPrivacy\DeletionMode;
use App\Models\Member;
use App\Services\Plugin\PluginServiceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The dls:privacy:export / erase commands (#1424).
 */
class PrivacyCommandsTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    private Member $subject;

    /** @var list<array{int, DeletionMode, ?int}> */
    public static array $erased = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/privacy-export-'.uniqid());
        File::ensureDirectoryExists($this->dir);
        self::$erased = [];

        $this->member('owner', MemberRole::SUPER_ADMIN);
        $this->member('admin', MemberRole::ADMIN);
        $this->subject = $this->member('alice', MemberRole::CONTRIBUTOR);
        $this->registerProvider('core-mock-privacy');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_export_writes_the_zip_with_its_manifest(): void
    {
        $path = $this->dir.'/alice.zip';
        $this->assertSame(0, Artisan::call('dls:privacy:export', ['member' => 'alice@example.com', '--output' => $path, '--as' => 'owner']));

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        $zip->close();
        $this->assertSame($this->subject->id, $manifest['user_id']);
        $this->assertSame('site', $manifest['scope']);
    }

    public function test_erase_asks_first_and_reports_each_provider(): void
    {
        $this->artisan('dls:privacy:erase', ['member' => 'alice', '--mode' => 'anonymize', '--as' => 'owner'])
            ->expectsConfirmation(__('admin/command/privacy.confirm_erase'), 'no')
            ->assertFailed();
        $this->assertSame([], self::$erased);

        $this->assertSame(0, Artisan::call('dls:privacy:erase', ['member' => 'alice', '--mode' => 'anonymize', '--scope' => 'network', '--as' => 'owner', '--force' => true, '--json' => true]));
        $out = json_decode(Artisan::output(), true);

        $this->assertSame([[$this->subject->id, DeletionMode::Anonymize, null]], self::$erased);
        $mock = array_values(array_filter($out['providers'], fn (array $p): bool => $p['provider'] === 'core-mock-privacy'));
        $this->assertSame(2, $mock[0]['anonymized']);
        $this->assertSame([], $mock[0]['errors']);
    }

    public function test_only_a_super_admin_with_valid_options_may_run_them(): void
    {
        $this->assertSame(1, Artisan::call('dls:privacy:export', ['member' => 'alice', '--output' => $this->dir.'/a.zip']));
        $this->assertSame(1, Artisan::call('dls:privacy:export', ['member' => 'alice', '--output' => $this->dir.'/a.zip', '--as' => 'admin']));
        $this->assertSame(1, Artisan::call('dls:privacy:export', ['member' => 'alice', '--scope' => 'planet', '--output' => $this->dir.'/a.zip', '--as' => 'owner']));
        $this->assertSame(1, Artisan::call('dls:privacy:export', ['member' => 'nobody', '--output' => $this->dir.'/a.zip', '--as' => 'owner']));
        $this->assertSame(1, Artisan::call('dls:privacy:export', ['member' => 'alice', '--output' => $this->dir.'/missing/a.zip', '--as' => 'owner']));
        $this->assertFileDoesNotExist($this->dir.'/a.zip');

        $this->assertSame(1, Artisan::call('dls:privacy:erase', ['member' => 'alice', '--as' => 'owner', '--force' => true]));
        $this->assertSame(1, Artisan::call('dls:privacy:erase', ['member' => 'alice', '--mode' => 'anonymize', '--as' => 'admin', '--force' => true]));
        $this->assertSame([], self::$erased);
    }

    private function registerProvider(string $key): void
    {
        $provider = new class($key) implements PrivacyDataProviderInterface
        {
            public function __construct(private readonly string $key) {}

            public function getPluginSlug(): string
            {
                return $this->key;
            }

            public function isCapabilityAvailable(): bool
            {
                return true;
            }

            public function privacyProviderKey(): string
            {
                return $this->key;
            }

            public function privacyDataDescription(): array
            {
                return ['en' => 'Command test provider'];
            }

            public function exportUserData(int $userId, ?int $siteId = null): UserDataExportDTO
            {
                return new UserDataExportDTO(providerKey: $this->key);
            }

            public function deleteUserData(int $userId, DeletionMode $mode, ?int $siteId = null): UserDataDeletionDTO
            {
                PrivacyCommandsTest::$erased[] = [$userId, $mode, $siteId];

                return new UserDataDeletionDTO(providerKey: $this->key, mode: $mode, anonymizedRecords: 2);
            }
        };

        $binding = $provider::class.'#'.$key;
        $this->app->instance($binding, $provider);
        $this->app->tag([$binding], PluginServiceResolver::CAPABILITY_TAG);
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
