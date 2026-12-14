<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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

namespace Tests\Unit\Services\Csp;

use App\Models\Plugin;
use App\Models\Theme;
use App\Services\Csp\CspBlocklistService;
use App\Services\Csp\CspExtensionLoader;
use App\Services\Csp\CspPolicyRegistry;
use App\Traits\RegistersCspPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Mockery;
use Tests\TestCase;

/**
 * An extension's manifest is found through its directory, not its slug (#1226)
 *
 * Official extensions have a kebab-case slug and a CamelCase directory
 * (`dixlase-onepage` lives in `themes/DixlaseOnePage`). The loader used to
 * build the manifest path from the slug, so no manifest `csp` section was
 * ever applied. Every extension here has a slug that differs from its
 * directory, and lives under a throwaway base path — never the real
 * `plugins/` or `themes/`.
 */
class CspExtensionLoaderDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    private CspPolicyRegistry $registry;

    private CspExtensionLoader $loader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/csp-directory-'.uniqid());
        File::ensureDirectoryExists($this->root.'/plugins/CspProbePlugin');
        File::ensureDirectoryExists($this->root.'/themes/CspProbeTheme');

        File::put($this->root.'/plugins/CspProbePlugin/plugin.json', (string) json_encode([
            'name' => 'CspProbePlugin',
            'slug' => 'csp-probe-plugin',
            'requires_inline_js' => true,
            'csp' => [
                'external_domains' => [
                    'scripts' => ['cdn.plugin-probe.example'],
                ],
            ],
        ]));
        File::put($this->root.'/themes/CspProbeTheme/theme.json', (string) json_encode([
            'name' => 'CspProbeTheme',
            'slug' => 'csp-probe-theme',
            'csp' => [
                'external_domains' => [
                    'fonts' => ['fonts.theme-probe.example'],
                ],
            ],
        ]));

        $langPath = $this->app->langPath();
        $this->app->setBasePath($this->root);
        $this->app->useLangPath($langPath);

        $this->registry = new CspPolicyRegistry();
        $this->loader = new CspExtensionLoader($this->registry);
        $this->app->instance(CspExtensionLoader::class, $this->loader);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_load_all_applies_the_manifests_of_an_enabled_plugin_and_the_active_theme(): void
    {
        $this->makePlugin(enabled: true);
        $theme = $this->makeTheme();
        DB::table('theme_settings')->insert([
            'site_id' => 1,
            'key' => 'enabled_theme_id',
            'value' => (string) $theme->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->loader->loadAll();

        $this->assertSame([
            'script-src' => ['https://cdn.plugin-probe.example'],
            'font-src' => ['https://fonts.theme-probe.example'],
        ], $this->registry->collectDirectives());
    }

    public function test_load_by_slug_looks_the_directory_up_from_the_record(): void
    {
        $this->makePlugin();
        $this->makeTheme();

        $this->assertSame(['script-src' => ['https://cdn.plugin-probe.example']], $this->loader->loadPlugin('csp-probe-plugin'));
        $this->assertSame(['font-src' => ['https://fonts.theme-probe.example']], $this->loader->loadTheme('csp-probe-theme'));
    }

    public function test_a_directory_name_without_a_record_still_resolves(): void
    {
        // Callers that already passed the directory name keep working.
        $this->assertSame(['script-src' => ['https://cdn.plugin-probe.example']], $this->loader->loadPlugin('CspProbePlugin'));
        $this->assertSame(['font-src' => ['https://fonts.theme-probe.example']], $this->loader->loadTheme('csp-probe-theme', 'CspProbeTheme'));
    }

    public function test_extension_csp_info_and_compatibility_read_the_manifest_by_slug(): void
    {
        $this->makePlugin();
        $this->makeTheme();

        $plugin = $this->loader->getExtensionCspInfo('plugin', 'csp-probe-plugin');
        $this->assertTrue($plugin['has_csp']);
        $this->assertSame(['https://cdn.plugin-probe.example' => ['script-src']], $plugin['domains']);

        $theme = $this->loader->getExtensionCspInfo('theme', 'csp-probe-theme');
        $this->assertTrue($theme['has_csp']);
        $this->assertSame(['https://fonts.theme-probe.example' => ['font-src']], $theme['domains']);

        $this->assertTrue($this->loader->requiresInlineJs('plugin', 'csp-probe-plugin'));
        $this->assertSame('inline_required', $this->loader->getCspCompatibility('plugin', 'csp-probe-plugin')['status']);
        $this->assertSame('csp_ready', $this->loader->getCspCompatibility('theme', 'csp-probe-theme')['status']);
    }

    public function test_blocklist_check_sees_the_declared_hosts(): void
    {
        $this->makePlugin();
        $this->makeTheme();

        $blocklist = Mockery::mock(CspBlocklistService::class);
        $blocklist->shouldReceive('isBlocklistCheckEnabled')->andReturn(true);
        $blocklist->shouldReceive('checkDomainsAgainstBlocklist')
            ->with(['https://cdn.plugin-probe.example'])
            ->once()
            ->andReturn([['domain' => 'cdn.plugin-probe.example', 'category' => 'probe']]);
        $blocklist->shouldReceive('checkDomainsAgainstBlocklist')
            ->with(['https://fonts.theme-probe.example'])
            ->once()
            ->andReturn([]);
        $this->app->instance(CspBlocklistService::class, $blocklist);

        $this->assertSame(
            [['domain' => 'cdn.plugin-probe.example', 'category' => 'probe']],
            $this->loader->checkAgainstBlocklist('plugin', 'csp-probe-plugin'),
        );
        $this->assertSame([], $this->loader->checkAgainstBlocklist('theme', 'csp-probe-theme'));
    }

    public function test_registers_csp_policy_trait_finds_the_manifest_by_slug(): void
    {
        $this->makePlugin();
        $this->makeTheme();

        $provider = new class
        {
            use RegistersCspPolicy;

            public function register(string $type, string $slug): array
            {
                return $this->registerCspFromJson($type, $slug);
            }
        };

        $provider->register('plugin', 'csp-probe-plugin');
        $provider->register('theme', 'csp-probe-theme');

        $this->assertSame([
            'script-src' => ['https://cdn.plugin-probe.example'],
            'font-src' => ['https://fonts.theme-probe.example'],
        ], $this->registry->collectDirectives());
    }

    public function test_declared_sources_still_pass_through_the_validator(): void
    {
        File::put($this->root.'/plugins/CspProbePlugin/plugin.json', (string) json_encode([
            'csp' => [
                'external_domains' => [
                    'scripts' => ['cdn.plugin-probe.example', '*', "'unsafe-eval'"],
                ],
            ],
        ]));
        $this->makePlugin(enabled: true);

        $this->loader->loadPlugins();

        $this->assertSame(['script-src' => ['https://cdn.plugin-probe.example']], $this->registry->collectDirectives());
    }

    private function makePlugin(bool $enabled = false): Plugin
    {
        return Plugin::forceCreate([
            'name' => 'CspProbePlugin',
            'namespace' => 'Plugins\\CspProbePlugin',
            'directory' => 'CspProbePlugin',
            'slug' => 'csp-probe-plugin',
            'version' => '1.0.0',
            'installed_at' => now(),
            'enabled_at' => $enabled ? now() : null,
        ]);
    }

    private function makeTheme(): Theme
    {
        return Theme::forceCreate([
            'name' => 'CspProbeTheme',
            'directory' => 'CspProbeTheme',
            'slug' => 'csp-probe-theme',
            'version' => '1.0.0',
            'installed_at' => now(),
        ]);
    }
}
