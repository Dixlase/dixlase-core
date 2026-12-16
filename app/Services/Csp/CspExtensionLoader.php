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

namespace App\Services\Csp;

use App\Models\Plugin;
use App\Models\Theme;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * @internal Core use only. Do not reference from plugins/themes
 *
 * CSP Extension Loader
 *
 * Reads CSP settings from plugin.json/theme.json of plugins and themes,
 * and automatically registers them in CspPolicyRegistry
 *
 * Priority:
 * 1. Denied domains (administrator settings) - highest priority block
 * 2. Declarations in plugin.json/theme.json - automatically allowed by default
 * 3. Trusted domains (administrator settings) - additional allowance
 */
class CspExtensionLoader
{
    protected CspPolicyRegistry $registry;

    /**
     * CSP directive mapping
     * plugin.json/theme.json key => CSP directive name
     */
    protected array $directiveMapping = [
        'scripts' => 'script-src',
        'styles' => 'style-src',
        'fonts' => 'font-src',
        'images' => 'img-src',
        'connect' => 'connect-src',
        'media' => 'media-src',
        'frames' => 'frame-src',
        'workers' => 'worker-src',
    ];

    public function __construct(CspPolicyRegistry $registry)
    {
        $this->registry = $registry;
    }

    /**
     * Load CSP settings from active plugins and themes, and register them in the registry
     */
    public function loadAll(): void
    {
        $this->loadPlugins();
        $this->loadThemes();
    }

    /**
     * Load CSP settings from active plugins
     */
    public function loadPlugins(): void
    {
        try {
            $plugins = Plugin::whereNotNull('enabled_at')->get();

            foreach ($plugins as $plugin) {
                $this->loadPlugin($plugin->slug, $plugin->directory);
            }
        } catch (\Exception $e) {
            // Could not load plugins
        }
    }

    /**
     * Load CSP settings from active themes
     */
    public function loadThemes(): void
    {
        try {
            // Get the currently active theme
            $activeThemeId = \DB::table('theme_settings')
                ->where('key', 'enabled_theme_id')
                ->value('value');

            if ($activeThemeId) {
                $theme = Theme::find($activeThemeId);
                if ($theme) {
                    $this->loadTheme($theme->slug, $theme->directory);
                }
            }
        } catch (\Exception $e) {
            // Could not load themes
        }
    }

    /**
     * Load CSP settings from a specific plugin
     *
     * The manifest is read from the plugin's directory, which is not the
     * slug (`dixlase-blog` lives in `plugins/DixlaseBlog`). When no directory
     * is given it is looked up from the installed plugin's record.
     *
     * @param  string  $slug  Plugin slug (cache key and registry source label)
     * @param  string|null  $directory  Plugin directory name, when the caller knows it
     */
    public function loadPlugin(string $slug, ?string $directory = null): array
    {
        return $this->loadFromJson($this->manifestPath('plugin', $slug, $directory), 'plugin', $slug);
    }

    /**
     * Load CSP settings from a specific theme
     *
     * The manifest is read from the theme's directory, which is not the slug
     * (`dixlase-onepage` lives in `themes/DixlaseOnePage`). When no directory
     * is given it is looked up from the installed theme's record.
     *
     * @param  string  $slug  Theme slug (cache key and registry source label)
     * @param  string|null  $directory  Theme directory name, when the caller knows it
     */
    public function loadTheme(string $slug, ?string $directory = null): array
    {
        return $this->loadFromJson($this->manifestPath('theme', $slug, $directory), 'theme', $slug);
    }

    /**
     * Resolve the directory an extension lives in
     *
     * Uses the given directory when there is one, otherwise the `directory`
     * column of the installed plugin or theme with that slug. Falls back to
     * the identifier itself when there is no record (or no database), so a
     * caller that already passes a directory name keeps working.
     *
     * @param  string  $type  'plugin' or 'theme'
     * @param  string  $slug  Extension slug (or directory name)
     */
    public function resolveDirectory(string $type, string $slug, ?string $directory = null): string
    {
        if ($directory !== null && $directory !== '') {
            return $directory;
        }

        try {
            $model = $type === 'plugin' ? Plugin::class : Theme::class;
            $resolved = $model::query()->where('slug', $slug)->value('directory');

            if (is_string($resolved) && $resolved !== '') {
                return $resolved;
            }
        } catch (\Throwable) {
            // No database (installer, early boot): fall back to the identifier
        }

        return $slug;
    }

    /**
     * Base directory that holds extensions of the given type
     *
     * @param  string  $type  'plugin' or 'theme'
     */
    protected function extensionsPath(string $type): string
    {
        return $type === 'plugin' ? base_path('plugins') : base_path('themes');
    }

    /**
     * Path to an extension's manifest (plugin.json / theme.json)
     *
     * @param  string  $type  'plugin' or 'theme'
     * @param  string  $slug  Extension slug (or directory name)
     */
    protected function manifestPath(string $type, string $slug, ?string $directory = null): string
    {
        $file = $type === 'plugin' ? 'plugin.json' : 'theme.json';

        return $this->extensionsPath($type).'/'.$this->resolveDirectory($type, $slug, $directory).'/'.$file;
    }

    /**
     * Load CSP settings from JSON file and register them in the registry
     */
    protected function loadFromJson(string $jsonPath, string $type, string $slug): array
    {
        if (! File::exists($jsonPath)) {
            return [];
        }

        $cacheKey = "csp_extension_{$type}_{$slug}";

        // Attempt to retrieve from cache
        $directives = Cache::remember($cacheKey, 3600, function () use ($jsonPath) {
            $content = File::get($jsonPath);
            $json = json_decode($content, true);

            if (! $json || ! isset($json['csp'])) {
                return [];
            }

            return $this->parseCspConfig($json['csp']);
        });

        if (! empty($directives)) {
            $this->registry->addDirectives($directives, "{$type}:{$slug}");
        }

        return $directives;
    }

    /**
     * Parse CSP settings and convert to directive array
     */
    protected function parseCspConfig(array $cspConfig): array
    {
        $directives = [];

        // Process external_domains section
        if (isset($cspConfig['external_domains']) && is_array($cspConfig['external_domains'])) {
            foreach ($cspConfig['external_domains'] as $key => $domains) {
                if (! is_array($domains)) {
                    continue;
                }

                $directiveName = $this->directiveMapping[$key] ?? null;
                if ($directiveName) {
                    $directives[$directiveName] = array_merge(
                        $directives[$directiveName] ?? [],
                        $this->normalizeDomains($domains)
                    );
                }
            }
        }

        // Backward compatibility: also support legacy format keys
        foreach ($this->directiveMapping as $jsonKey => $directiveName) {
            if (isset($cspConfig[$jsonKey]) && is_array($cspConfig[$jsonKey])) {
                $directives[$directiveName] = array_merge(
                    $directives[$directiveName] ?? [],
                    $this->normalizeDomains($cspConfig[$jsonKey])
                );
            }
        }

        return $directives;
    }

    /**
     * Normalize domain array
     *
     * A bare host (`cdn.example.com`) gets `https://` prepended. Anything
     * else — a keyword such as `'self'`, a scheme source such as `data:`, a
     * non-string — is passed through untouched so CspSourceValidator judges
     * the value the author actually wrote. (Prefixing it would turn `*` into
     * `https://*`, a valid source that matches every HTTPS origin.)
     */
    protected function normalizeDomains(array $domains): array
    {
        return array_values(array_map(function ($domain) {
            if (is_string($domain)
                && ! str_contains($domain, '://')
                && preg_match('~^(\*\.)?[a-z0-9-]+(\.[a-z0-9-]+)+(:([0-9]+|\*))?(/.*)?$~i', $domain)) {
                return 'https://'.$domain;
            }

            return $domain;
        }, $domains));
    }

    /**
     * Get the CSP sources an extension manifest declares that the registry would reject
     *
     * Used by the extension card so the admin can see what was dropped. The
     * same values are logged when the registry receives them at runtime;
     * sources added from code (CspPolicyProvider, csp_add_directive()) are
     * only visible in that log.
     *
     * @param  string  $type  'plugin' or 'theme'
     * @param  string  $directory  Extension directory name
     * @return array<int, array{directive: string, value: string, reason: string}>
     */
    public function getRejectedSources(string $type, string $directory): array
    {
        $file = $type === 'plugin' ? 'plugin.json' : 'theme.json';

        return $this->getRejectedSourcesFromManifest($this->extensionsPath($type).'/'.$directory.'/'.$file);
    }

    /**
     * Get the rejected CSP sources declared in a manifest file
     *
     * @return array<int, array{directive: string, value: string, reason: string}>
     */
    public function getRejectedSourcesFromManifest(string $manifestPath): array
    {
        if ($manifestPath === '' || ! File::exists($manifestPath)) {
            return [];
        }

        try {
            $json = json_decode(File::get($manifestPath), true);
        } catch (\Throwable) {
            return [];
        }

        if (! is_array($json) || ! isset($json['csp']) || ! is_array($json['csp'])) {
            return [];
        }

        return (new CspSourceValidator())->filter($this->parseCspConfig($json['csp']))['rejected'];
    }

    /**
     * Get extension CSP settings (for UI display)
     *
     * @param  string  $type  'plugin' or 'theme'
     * @param  string  $slug  Slug
     * @param  string|null  $directory  Directory name; looked up from the slug when omitted
     */
    public function getExtensionCspInfo(string $type, string $slug, ?string $directory = null): array
    {
        $path = $this->manifestPath($type, $slug, $directory);

        if (! File::exists($path)) {
            return [
                'has_csp' => false,
                'domains' => [],
            ];
        }

        $content = File::get($path);
        $json = json_decode($content, true);

        if (! $json || ! isset($json['csp'])) {
            return [
                'has_csp' => false,
                'domains' => [],
            ];
        }

        $directives = $this->parseCspConfig($json['csp']);
        $allDomains = [];

        foreach ($directives as $directive => $domains) {
            foreach ($domains as $domain) {
                $allDomains[$domain] = $allDomains[$domain] ?? [];
                $allDomains[$domain][] = $directive;
            }
        }

        return [
            'has_csp' => true,
            'domains' => $allDomains,
            'directives' => $directives,
        ];
    }

    /**
     * Check extension CSP domains against blocklist
     *
     * @param  string  $type  'plugin' or 'theme'
     * @param  string  $slug  Slug
     * @param  string|null  $directory  Directory name; looked up from the slug when omitted
     * @return array Information about domains matched in blocklist
     */
    public function checkAgainstBlocklist(string $type, string $slug, ?string $directory = null): array
    {
        $blocklistService = app(CspBlocklistService::class);

        // Skip if blocklist checking is disabled
        if (! $blocklistService->isBlocklistCheckEnabled()) {
            return [];
        }

        // Get extension CSP information
        $cspInfo = $this->getExtensionCspInfo($type, $slug, $directory);

        if (! $cspInfo['has_csp'] || empty($cspInfo['domains'])) {
            return [];
        }

        // Extract domain list
        $domains = array_keys($cspInfo['domains']);

        // Check against blocklist
        return $blocklistService->checkDomainsAgainstBlocklist($domains);
    }

    /**
     * Check multiple extensions' CSP domains against blocklist
     *
     * @param  array  $extensions  [['type' => 'plugin', 'slug' => 'xxx', 'directory' => 'Xxx'], ...] ('directory' optional)
     * @return array Match results per extension
     */
    public function checkMultipleAgainstBlocklist(array $extensions): array
    {
        $results = [];

        foreach ($extensions as $ext) {
            $type = $ext['type'] ?? '';
            $slug = $ext['slug'] ?? '';

            if ($type && $slug) {
                $matches = $this->checkAgainstBlocklist($type, $slug, $ext['directory'] ?? null);
                if (! empty($matches)) {
                    $results[] = [
                        'type' => $type,
                        'slug' => $slug,
                        'matches' => $matches,
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * Check if extension requires inline JS
     *
     * @param  string  $type  'plugin' or 'theme'
     * @param  string  $slug  Slug
     * @param  string|null  $directory  Directory name; looked up from the slug when omitted
     */
    public function requiresInlineJs(string $type, string $slug, ?string $directory = null): bool
    {
        $path = $this->manifestPath($type, $slug, $directory);

        if (! File::exists($path)) {
            return false;
        }

        try {
            $content = File::get($path);
            $json = json_decode($content, true);

            return (bool) ($json['requires_inline_js'] ?? false);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get extension CSP compatibility status
     *
     * @param  string  $type  'plugin' or 'theme'
     * @param  string  $slug  Slug
     * @param  string|null  $directory  Directory name; looked up from the slug when omitted
     * @return array CSP compatibility information
     */
    public function getCspCompatibility(string $type, string $slug, ?string $directory = null): array
    {
        $path = $this->manifestPath($type, $slug, $directory);

        if (! File::exists($path)) {
            return [
                'status' => 'unknown',
                'requires_inline_js' => false,
                'has_csp_config' => false,
                'csp_ready' => false,
            ];
        }

        try {
            $content = File::get($path);
            $json = json_decode($content, true);

            $requiresInlineJs = (bool) ($json['requires_inline_js'] ?? false);
            $hasCspConfig = isset($json['csp']);

            // CSP Ready = no inline JS required AND has CSP settings (or doesn't use external resources)
            $cspReady = ! $requiresInlineJs;

            if ($requiresInlineJs) {
                $status = 'inline_required';
            } elseif ($hasCspConfig) {
                $status = 'csp_ready';
            } else {
                $status = 'compatible';
            }

            return [
                'status' => $status,
                'requires_inline_js' => $requiresInlineJs,
                'has_csp_config' => $hasCspConfig,
                'csp_ready' => $cspReady,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unknown',
                'requires_inline_js' => false,
                'has_csp_config' => false,
                'csp_ready' => false,
            ];
        }
    }

    /**
     * Check if extension can be activated in strict mode
     *
     * @param  string  $type  'plugin' or 'theme'
     * @param  string  $slug  Slug
     * @param  string|null  $directory  Directory name; looked up from the slug when omitted
     * @return array ['allowed' => bool, 'reason' => string|null]
     */
    public function canEnableInStrictMode(string $type, string $slug, ?string $directory = null): array
    {
        $compatibility = $this->getCspCompatibility($type, $slug, $directory);

        if ($compatibility['requires_inline_js']) {
            return [
                'allowed' => false,
                'reason' => 'requires_inline_js',
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
        ];
    }

    /**
     * Clear cache
     */
    public function clearCache(?string $type = null, ?string $slug = null): void
    {
        if ($type && $slug) {
            Cache::forget("csp_extension_{$type}_{$slug}");
        } else {
            // Full cache clearing must be done individually
            // Get and clear the plugin and theme list
            try {
                $plugins = Plugin::all();
                foreach ($plugins as $plugin) {
                    Cache::forget("csp_extension_plugin_{$plugin->slug}");
                }

                $themes = Theme::all();
                foreach ($themes as $theme) {
                    Cache::forget("csp_extension_theme_{$theme->slug}");
                }
            } catch (\Exception $e) {
                // Ignore if database is not configured
            }
        }
    }

    /**
     * Add or update CSP section in plugin.json/theme.json
     *
     * @param  string|null  $directory  Directory name; looked up from the slug when omitted
     */
    public function updateCspConfig(string $type, string $slug, array $cspConfig, ?string $directory = null): bool
    {
        $path = $this->manifestPath($type, $slug, $directory);

        if (! File::exists($path)) {
            return false;
        }

        $content = File::get($path);
        $json = json_decode($content, true);

        if (! $json) {
            return false;
        }

        $json['csp'] = $cspConfig;

        $result = File::put($path, json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        if ($result) {
            $this->clearCache($type, $slug);
        }

        return $result !== false;
    }
}
