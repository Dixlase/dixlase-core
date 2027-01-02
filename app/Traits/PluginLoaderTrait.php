<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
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

namespace App\Traits;

use App\Contracts\Admin\AdminNavigationManagerInterface;
use App\Contracts\Repositories\PluginRepositoryInterface;
use App\Services\Plugin\GuardedPluginLoader;
use App\Services\Plugin\PluginBootFailures;
use App\Support\ExtensionManagementCommands;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use RuntimeException;
use Throwable;

/**
 * Plugin resource loading mechanism
 */
trait PluginLoaderTrait
{
    use ConfigLoaderTrait;

    /**
     * Lazy resolution of PluginRepositoryInterface
     */
    protected function resolvePluginRepository(): PluginRepositoryInterface
    {
        return app(PluginRepositoryInterface::class);
    }

    /**
     * Lazy resolution of AdminNavigationManagerInterface
     */
    protected function resolveAdminNavigationManager(): AdminNavigationManagerInterface
    {
        return app(AdminNavigationManagerInterface::class);
    }

    /**
     * Load enabled plugins
     */
    public function loadEnabledPlugins()
    {
        // Skip the plugin loader while an extension is being managed.
        // Otherwise a plugin that fails at boot takes down the command that disables it.
        if (ExtensionManagementCommands::isRunning()) {
            return;
        }

        // Get enabled plugins via repository (including table existence check)
        $plugins = $this->resolvePluginRepository()->getEnabled();

        foreach ($plugins as $plugin) {
            $pluginName = $plugin->name;
            $pluginDirectory = $plugin->directory;
            $pluginSlug = $plugin->slug;
            $pluginPath = base_path('plugins/'.$pluginDirectory);
            $customPluginPath = base_path('custom/plugins/'.$pluginDirectory);

            // An enabled plugin whose directory has gone (moved aside, removed
            // by a deploy, replaced by a fresh clone) is skipped and reported.
            // Going on would reach the autoloader for a file that is no longer
            // there, and that failure happens before the guard below (#1572).
            if (! is_dir($pluginPath)) {
                $this->recordPluginLoadFailure(
                    $pluginDirectory,
                    new RuntimeException('The plugin is enabled, but its directory plugins/'.$pluginDirectory.' does not exist.'),
                );

                continue;
            }

            // Load plugin files
            $this->loadPluginFiles($pluginName, $pluginPath, $customPluginPath, $pluginSlug);

            // Register service providers (after loading plugin files)
            $providerClass = $this->resolvePluginServiceProvider($pluginName, $pluginDirectory);

            if ($providerClass) {
                // Behind the guard: a plugin that throws from register() or
                // boot() is skipped, rather than stopping the application
                // and every artisan command with it.
                $this->app->make(GuardedPluginLoader::class)->load($providerClass, $pluginDirectory);
            }
        }
    }

    /**
     * Load plugin resources
     */
    protected function loadPluginFiles($pluginName, $pluginPath, $customPluginPath, $pluginSlug = null)
    {
        $fileTypes = config('app.file_types', []);

        foreach ($fileTypes as $type => $settings) {
            $coreSubPath = "{$pluginPath}/{$settings['path']}";
            $customSubPath = "{$customPluginPath}/{$settings['path']}";

            $this->loadFilesByType($type, $coreSubPath, $customSubPath, $pluginSlug);
        }
    }

    /**
     * Load processing by file type
     *
     * Note: routes are excluded as they are loaded by PluginServiceProvider::loadPluginRoutes()
     */
    protected function loadFilesByType($type, $defaultPath, $customPath, $pluginSlug)
    {
        switch ($type) {
            case 'config':
                $this->loadPluginConfigs($defaultPath, $customPath, $pluginSlug);
                break;
            case 'routes':
                // Exclude routes as they are loaded by PluginServiceProvider::loadPluginRoutes()
                // $this->loadPluginRoutes($customPath, $defaultPath);
                break;
            case 'lang':
                $this->loadPluginTranslations($customPath, $defaultPath, $pluginSlug);
                break;
            case 'views':
                $this->loadPluginViews($customPath, $defaultPath, $pluginSlug);
                break;
            case 'migrations':
                // Plugin/theme migrations are intentionally NOT registered
                // with Laravel's stock migrator here. They are applied via
                // PluginMigrator / ThemeMigrator (PluginInstall and
                // ThemeInstall commands), which record into the dedicated
                // dls_plugin_migrations / dls_theme_migrations ledgers and
                // namespace ran-state by slug. Registering them with the
                // stock migrator as well would cause:
                //   1. Duplicate ledger tracking (rows in both dls_migrations
                //      and dls_plugin_migrations / dls_theme_migrations).
                //   2. `php artisan migrate` re-running already-applied
                //      plugin/theme migrations after a rename, hitting
                //      "table already exists" because the stock ledger
                //      has no record of them.
                break;
            default:
                $this->loadCustomFiles($type, $defaultPath, $customPath, $pluginSlug);
        }
    }

    /**
     * Load config
     */
    protected function loadPluginConfigs($corePath, $customPath, $pluginSlug)
    {
        // Store plugin settings in individual namespace
        $pluginConfigs = $this->loadConfigFiles($corePath);
        $customConfigs = $this->loadConfigFiles($customPath);

        foreach ($customConfigs as $key => $customConfig) {
            if (isset($pluginConfigs[$key])) {
                $pluginConfigs[$key] = array_merge_recursive($pluginConfigs[$key], $customConfig);
            } else {
                $pluginConfigs[$key] = $customConfig;
            }
        }

        // Register with prefix like `users-plugin.auth`
        foreach ($pluginConfigs as $key => $value) {
            config(["{$pluginSlug}.{$key}" => $value]);
        }

        // New structure: load config/admin/navigation.php with priority
        $adminNavConfigFile = $corePath.'/admin/navigation.php';
        if (file_exists($adminNavConfigFile)) {
            $this->mergeAdminNavigationFile($adminNavConfigFile);
        } else {
            // Legacy structure: merge navigation if admin.php file exists
            $adminConfigFile = $corePath.'/admin.php';
            if (file_exists($adminConfigFile)) {
                $this->mergeAdminNavConfig($adminConfigFile);
            }
        }

        // Also check for custom admin/navigation.php file
        $customAdminNavConfigFile = $customPath.'/admin/navigation.php';
        if (file_exists($customAdminNavConfigFile)) {
            $this->mergeAdminNavigationFile($customAdminNavConfigFile);
        } else {
            // Also check for custom admin.php file
            $customAdminConfigFile = $customPath.'/admin.php';
            if (file_exists($customAdminConfigFile)) {
                $this->mergeAdminNavConfig($customAdminConfigFile);
            }
        }
    }

    /**
     * Load routes
     *
     * Note: admin.php is excluded because it's loaded in PluginServiceProvider::loadPluginRoutes()
     */
    protected function loadPluginRoutes($customPath, $defaultPath)
    {
        $paths = array_filter([$customPath, $defaultPath]);
        foreach ($paths as $path) {
            if (is_dir($path)) {
                foreach (glob("{$path}/*.php") as $routeFile) {
                    // Exclude admin.php as it's loaded in PluginServiceProvider
                    if (basename($routeFile) === 'admin.php') {
                        continue;
                    }
                    Route::middleware('web')->group($routeFile);
                }
            }
        }
    }

    /**
     * Load views
     */
    protected function loadPluginViews($customPath, $defaultPath, $namespace)
    {
        if (is_dir($customPath)) {
            View::addNamespace($namespace, $customPath);
        }

        if (is_dir($defaultPath)) {
            View::addNamespace($namespace, $defaultPath);
        }
    }

    /**
     * Load language files
     */
    protected function loadPluginTranslations($customPath, $corePath, $namespace)
    {
        $paths = array_filter([$customPath, $corePath]);
        foreach ($paths as $path) {
            if (is_dir($path)) {
                $this->loadTranslationsFrom($path, $namespace);
            }
        }

        // $translations = Lang::getLoader()->load(app()->getLocale(), 'admin');
    }

    /**
     * No-op kept for backward source compatibility.
     *
     * Plugin/theme migrations are applied through PluginMigrator /
     * ThemeMigrator (PluginInstall and ThemeInstall commands) and are
     * recorded in the dedicated dls_plugin_migrations /
     * dls_theme_migrations ledgers — they must NOT be handed to the
     * stock migrator via loadMigrationsFrom(). See the comment under
     * `case 'migrations'` in loadFilesByType() for the full rationale.
     *
     * @deprecated Stock-migrator registration of plugin/theme paths is
     *             intentionally disabled. Do not re-enable.
     */
    protected function loadPluginMigrations($customPath, $corePath)
    {
        // Intentionally empty.
    }

    /**
     * Resolve the plugin's service provider.
     *
     * Earlier revisions also checked `custom\plugins\{Plugin}\App\
     * Providers\{Plugin}ServiceProvider` (lowercase `custom\plugins`)
     * as a site-level override. PSR-4 normalizes namespaces to studly
     * case, so that branch could never resolve a class — it was dead
     * code that conflicted with the correct
     * `Custom\Plugins\{Plugin}\App\Providers\...` form planned for the
     * deferred override system. It was removed so the future loader
     * has a clean slate. See
     * .backlog/custom-overrides-plugin-theme.md.
     */
    protected function resolvePluginServiceProvider(string $pluginName, string $pluginDirectory): ?string
    {
        $defaultProvider = "Plugins\\{$pluginDirectory}\\App\\Providers\\{$pluginDirectory}ServiceProvider";

        // class_exists() runs the autoloader. When the autoload map still
        // names a provider file that is gone, the failed include becomes an
        // exception here, before GuardedPluginLoader can guard anything. It
        // is caught, reported like any other plugin that cannot start, and
        // the plugin is skipped (#1572).
        try {
            return class_exists($defaultProvider) ? $defaultProvider : null;
        } catch (Throwable $e) {
            $this->recordPluginLoadFailure($pluginDirectory, $e, $defaultProvider);

            return null;
        }
    }

    /**
     * Report a plugin that could not be loaded, without stopping the request
     *
     * Goes through PluginBootFailures, as a plugin that throws from
     * register() or boot() does, so the failure is logged and audited in the
     * same place. Reporting must never become a second failure.
     */
    protected function recordPluginLoadFailure(string $pluginDirectory, Throwable $e, ?string $providerClass = null): void
    {
        $providerClass ??= "Plugins\\{$pluginDirectory}\\App\\Providers\\{$pluginDirectory}ServiceProvider";

        try {
            app(PluginBootFailures::class)->record($pluginDirectory, $providerClass, 'load', $e);
        } catch (Throwable) {
            // The plugin is skipped either way.
        }
    }

    /**
     * Get plugin meta information
     */
    protected function getPluginMetadata($pluginDirectory)
    {
        $composerJsonPath = $pluginDirectory.'/composer.json';

        if (file_exists($composerJsonPath)) {
            return json_decode(file_get_contents($composerJsonPath), true);
        }
    }

    /**
     * Get all plugin meta information
     */
    public function getAllPluginsMetadata()
    {
        $pluginDirectories = glob(base_path('plugins/*'), GLOB_ONLYDIR);
        $metadata = [];

        foreach ($pluginDirectories as $pluginDirectory) {
            $meta = $this->getPluginMetadata($pluginDirectory);
            if ($meta) {
                $metadata[] = $meta;
            }
        }

        return $metadata;
    }

    /**
     * Merge arbitrary plugin settings
     *
     * @param  string  $configFile  Path to the plugin's config file
     * @param  string  $configKey  Key to store in config() (e.g., 'auth', 'admin.nav')
     */
    public function mergePluginConfig($configFile, $configKey)
    {
        if (! file_exists($configFile)) {
            return; // Skip if settings file does not exist
        }

        $pluginConfig = require $configFile;

        if (! is_array($pluginConfig)) {
            return; // Skip if settings file is invalid
        }

        // Get existing settings
        $existingConfig = config($configKey, []);

        // Merge using custom recursive merge function
        $mergedConfig = $this->recursiveArrayMergeOverwrite($existingConfig, $pluginConfig);

        // Apply merged settings
        config([$configKey => $mergedConfig]);
    }

    /**
     * Merge new structure navigation file (config/admin/navigation.php)
     *
     * @param  string  $configFile  Plugin navigation settings file
     */
    public function mergeAdminNavigationFile($configFile)
    {
        $this->resolveAdminNavigationManager()->mergeNavigationFile($configFile);
    }

    /**
     * Merge admin panel navigation (`admin.nav`) (for old structure)
     *
     * @param  string  $configFile  Plugin navigation settings file
     */
    public function mergeAdminNavConfig($configFile)
    {
        $this->resolveAdminNavigationManager()->mergeNavConfig($configFile);
    }

    /**
     * Recursively merge arrays (overwrite if same key exists)
     *
     * @param  array  $base  Original settings
     * @param  array  $override  Additional settings
     * @return array Merged array
     */
    protected function recursiveArrayMergeOverwrite(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key])) {
                // Recursively merge if both are arrays
                $base[$key] = $this->recursiveArrayMergeOverwrite($base[$key], $value);
            } else {
                // Overwrite if not an array
                $base[$key] = $value;
            }
        }

        return $base;
    }
}
