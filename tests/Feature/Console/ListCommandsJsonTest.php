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

use App\Enums\MemberRole;
use App\Models\BackupRecord;
use App\Models\CustomRole;
use App\Models\ExtensionSource;
use App\Models\Plugin;
use App\Models\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * The --json option of the list commands (#1420).
 */
class ListCommandsJsonTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<int, array<string, mixed>>
     */
    private function listJson(string $command, array $parameters = []): array
    {
        $this->assertSame(0, Artisan::call($command, $parameters + ['--json' => true]));
        $decoded = json_decode(Artisan::output(), true);
        $this->assertIsArray($decoded, $command.' printed no JSON');

        return $decoded;
    }

    public function test_an_empty_list_is_an_empty_array(): void
    {
        foreach (['dls:plugin:list', 'dls:theme:list', 'dls:backup:list', 'dls:source:list', 'dls:role:list'] as $command) {
            $this->assertSame([], $this->listJson($command), $command);
        }
    }

    public function test_plugin_list(): void
    {
        Plugin::create(['name' => 'Sample', 'directory' => 'Sample', 'slug' => 'sample', 'namespace' => 'Plugins\\Sample', 'version' => '1.0.0']);

        $plugins = $this->listJson('dls:plugin:list');
        $this->assertSame('sample', $plugins[0]['slug']);
        $this->assertSame('1.0.0', $plugins[0]['version']);
        $this->assertFalse($plugins[0]['enabled']);

        // The table shows the columns it names
        $this->artisan('dls:plugin:list')
            ->expectsTable(['ID', 'Name', 'Slug', 'Version', 'Status'], [[$plugins[0]['id'], 'Sample', 'sample', '1.0.0', 'Disabled']])
            ->assertSuccessful();
    }

    public function test_theme_list(): void
    {
        Theme::create(['name' => 'Sample', 'package_name' => 'dixlase/sample', 'directory' => 'Sample', 'slug' => 'sample', 'namespace' => 'Themes\\Sample', 'version' => '2.0.0', 'installed_at' => now()]);

        $themes = $this->listJson('dls:theme:list');
        $this->assertSame('Sample', $themes[0]['directory']);
        $this->assertFalse($themes[0]['enabled']);
    }

    public function test_backup_list_gives_bytes_and_dates(): void
    {
        BackupRecord::create([
            'plugin_slug' => 'dixlase-backup', 'type' => BackupRecord::TYPE_FULL, 'targets' => ['core', 'database'],
            'file_path' => '/backups/test.zip', 'file_name' => 'test.zip', 'file_size' => 1048576,
            'is_encrypted' => false, 'verification_status' => BackupRecord::VERIFICATION_UNCHECKED,
            'status' => BackupRecord::STATUS_COMPLETED,
        ]);

        $backups = $this->listJson('dls:backup:list');
        $this->assertSame(1048576, $backups[0]['file_size']);
        $this->assertSame(['core', 'database'], $backups[0]['targets']);
        $this->assertNotNull($backups[0]['created_at']);
    }

    public function test_site_list(): void
    {
        $sites = $this->listJson('dls:site:list');
        $this->assertNotEmpty($sites);
        $this->assertIsBool($sites[0]['primary']);
    }

    public function test_source_list_never_prints_the_token(): void
    {
        ExtensionSource::query()->create(['name' => 'Sample', 'type' => 'github', 'base_url' => 'https://api.github.com', 'owner' => 'SampleOrg', 'auth_token' => 'ghp_secret_value', 'priority' => 0]);

        Artisan::call('dls:source:list', ['--json' => true]);
        $output = Artisan::output();
        $this->assertSame('SampleOrg', json_decode($output, true)[0]['owner']);
        $this->assertStringNotContainsString('ghp_secret_value', $output);
    }

    public function test_role_list(): void
    {
        CustomRole::create(['slug' => 'writer', 'name' => ['en' => 'Writer'], 'base_role' => MemberRole::EDITOR]);

        $roles = $this->listJson('dls:role:list');
        $this->assertSame('writer', $roles[0]['slug']);
        $this->assertSame('editor', $roles[0]['base_role']);
        $this->assertSame([], $this->listJson('dls:role:list', ['slug' => 'writer']));
    }
}
