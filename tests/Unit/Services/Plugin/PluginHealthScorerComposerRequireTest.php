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

namespace Tests\Unit\Services\Plugin;

use App\DTO\Plugin\HealthIssue;
use App\DTO\Plugin\HealthScoreResult;
use App\Enums\PluginHealthStatus;
use App\Models\PluginAudit;
use App\Services\Licensing\LicenseValidator;
use App\Services\Plugin\PluginHealthScorer;
use App\Services\Plugin\PluginPermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Mockery;
use Tests\TestCase;

/**
 * A composer.json `require` entry core will never install lowers a plugin's
 * health score as a warning (dixlase-core#615).
 *
 * The plugin directory is a throwaway one under storage/framework/testing,
 * reached through pluginDirectory(), so nothing under plugins/ is touched.
 */
class PluginHealthScorerComposerRequireTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'composer-require-fixture';

    private PluginHealthScorer $scorer;

    protected function setUp(): void
    {
        parent::setUp();

        ComposerDirectoryStubScorer::$directory = storage_path('framework/testing/composer-require-scorer-'.uniqid());
        File::ensureDirectoryExists(ComposerDirectoryStubScorer::$directory);

        $permissions = Mockery::mock(PluginPermissionService::class);
        $permissions->shouldReceive('getSignatureInfo')->andReturn(['status' => 'valid'])->byDefault();
        $permissions->shouldReceive('getOptionalPermissions')->andReturn([])->byDefault();
        $permissions->shouldReceive('getPermissions')->andReturn([])->byDefault();

        $this->scorer = new ComposerDirectoryStubScorer($permissions, new LicenseValidator());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(ComposerDirectoryStubScorer::$directory);

        parent::tearDown();
    }

    /**
     * @param  array<string, string>|null  $require  null = no composer.json
     */
    private function scoreWith(?array $require): HealthScoreResult
    {
        if ($require !== null) {
            File::put(ComposerDirectoryStubScorer::$directory.'/composer.json', json_encode(['require' => $require]));
        }

        // Without an audit row the scorer stops at NotVerified.
        PluginAudit::saveAuditResult(self::SLUG, [
            'has_mismatches' => false,
            'mismatches' => [],
            'matches_count' => 0,
            'total_checked' => 5,
        ]);

        return $this->scorer->calculate(self::SLUG);
    }

    /**
     * @return array<HealthIssue>
     */
    private function dependencyIssues(HealthScoreResult $result): array
    {
        return array_values(array_filter($result->issues, fn ($i) => $i->type === 'disallowed_composer_dependency'));
    }

    public function test_each_package_core_will_not_install_is_a_warning(): void
    {
        $result = $this->scoreWith([
            'php' => '^8.3',
            'league/commonmark' => '^2.4',
            'some/dependency' => '^1.2',
        ]);

        $issues = $this->dependencyIssues($result);
        $this->assertCount(2, $issues);
        $this->assertSame('warning', $issues[0]->severity);
        $this->assertSame(-5, $issues[0]->deduction);
        $this->assertStringContainsString('league/commonmark', $issues[0]->description);
        $this->assertStringContainsString('some/dependency', $issues[1]->description);
        $this->assertFalse($result->hasCriticalIssue, 'The rule warns; it must not block on its own.');
    }

    public function test_one_such_package_alone_keeps_an_otherwise_clean_plugin_healthy(): void
    {
        $result = $this->scoreWith(['league/commonmark' => '^2.4']);

        $this->assertCount(1, $this->dependencyIssues($result));
        $this->assertSame(PluginHealthStatus::Healthy, $result->status, 'Strict admits Healthy, so one warning must not lock a plugin out.');
    }

    public function test_the_platform_and_dixlase_packages_are_not_reported(): void
    {
        $result = $this->scoreWith([
            'php' => '^8.3',
            'ext-intl' => '*',
            'dixlase/dixlase-core' => '^0.3',
        ]);

        $this->assertSame([], $this->dependencyIssues($result));
    }

    public function test_a_plugin_without_composer_json_is_not_reported(): void
    {
        $this->assertSame([], $this->dependencyIssues($this->scoreWith(null)));
    }

    public function test_a_broken_composer_json_is_not_reported_by_this_check(): void
    {
        File::put(ComposerDirectoryStubScorer::$directory.'/composer.json', '{ not json');

        $this->assertSame([], $this->dependencyIssues($this->scoreWith(null)));
    }

    public function test_the_deduction_is_a_declared_rule(): void
    {
        $this->assertSame(-5, PluginHealthStatus::getDeductionRules()['disallowed_composer_dependency'] ?? null);
        $this->assertFalse(PluginHealthStatus::isCriticalIssue('disallowed_composer_dependency'));
    }
}

/**
 * Looks for the plugin in a throwaway directory instead of plugins/<name>.
 */
class ComposerDirectoryStubScorer extends PluginHealthScorer
{
    public static string $directory = '';

    protected function pluginDirectory(string $pluginSlug): string
    {
        return static::$directory;
    }
}
