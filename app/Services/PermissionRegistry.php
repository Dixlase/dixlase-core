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

declare(strict_types=1);

namespace App\Services;

use App\Enums\MemberRole;
use App\Enums\PermissionGrantType;
use App\Helpers\PluginHelper;
use App\Models\Member;
use App\Models\Plugin;
use App\Models\RolePermissionOverride;
use App\Support\Cache\CacheKey;
use App\Support\ComposerLocalManifest;
use App\Support\ExtensionDirectories;
use Illuminate\Support\Facades\Cache;

/**
 * Permission Registry Service
 *
 * Merges default permissions (plugin roles.php — see resolvePluginRolesPath())
 * and overrides (DB)
 * Service that provides effective permissions
 */
class PermissionRegistry
{
    /**
     * Cache TTL (seconds)
     */
    protected const CACHE_TTL = 300;

    /**
     * Cache key domain under the core / plugin scope.
     */
    protected const CACHE_DOMAIN = 'permissions';

    /**
     * Registered plugin permission definitions
     *
     * @var array<string, array>
     */
    protected static array $pluginPermissions = [];

    /**
     * Register plugin permission definition
     * Called in ServiceProvider's register()
     */
    public static function registerPlugin(string $pluginSlug, array $permissions): void
    {
        self::$pluginPermissions[$pluginSlug] = $permissions;
        self::clearCache();
    }

    /**
     * Unregister plugin permission definition
     */
    public static function unregisterPlugin(string $pluginSlug): void
    {
        unset(self::$pluginPermissions[$pluginSlug]);
        self::clearCache();
    }

    /**
     * Get effective permission (Core feature)
     *
     * @param  string  $menuKey  Menu key (e.g., settings.base.index)
     * @return array{access_roles: int, view_roles: int, is_overridden: bool, default_access_roles: int, default_view_roles: int}|null
     */
    public static function getEffective(string $menuKey): ?array
    {
        $cacheKey = CacheKey::core(self::CACHE_DOMAIN, $menuKey);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($menuKey) {
            // Get default value (from nested structure)
            $default = self::getDefaultFromNestedConfig($menuKey);

            if ($default === null) {
                return;
            }

            // Get override
            $override = RolePermissionOverride::getCoreOverride($menuKey);

            if ($override) {
                return [
                    'access_roles' => $override->access_roles ?? $default['access_roles'],
                    'view_roles' => $override->view_roles ?? $default['view_roles'],
                    'is_overridden' => true,
                    'default_access_roles' => $default['access_roles'],
                    'default_view_roles' => $default['view_roles'],
                ];
            }

            return [
                'access_roles' => $default['access_roles'],
                'view_roles' => $default['view_roles'],
                'is_overridden' => false,
                'default_access_roles' => $default['access_roles'],
                'default_view_roles' => $default['view_roles'],
            ];
        });
    }

    /**
     * Get permission from nested config using dot notation key
     *
     * @param  string  $menuKey  Menu key in dot notation (e.g., settings.base.index)
     * @return array{access_roles: int, view_roles: int}|null
     */
    protected static function getDefaultFromNestedConfig(string $menuKey): ?array
    {
        // Core and plugin permissions use the same nested shape and differ
        // only in where the array comes from. This used to be a byte-for-byte
        // copy of getDefaultFromNestedArray(), which is the kind of duplicate
        // that gets fixed on one side only.
        return self::getDefaultFromNestedArray(config('roles.permissions', []), $menuKey);
    }

    /**
     * Get effective permission (plugin feature)
     *
     * @param  string  $pluginSlug  Plugin slug
     * @param  string  $menuKey  Menu key
     * @return array{access_roles: int, view_roles: int, is_overridden: bool, default_access_roles: int, default_view_roles: int}|null
     */
    public static function getPluginEffective(string $pluginSlug, string $menuKey): ?array
    {
        $cacheKey = CacheKey::plugin($pluginSlug, self::CACHE_DOMAIN, $menuKey);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($pluginSlug, $menuKey) {
            // Get plugin default value
            $default = self::getPluginDefault($pluginSlug, $menuKey);

            if ($default === null) {
                // Use ADMIN permission as default when no default exists
                $default = [
                    'access_roles' => MemberRole::ADMIN->value,
                    'view_roles' => MemberRole::ADMIN->value,
                ];
            }

            // Get override
            $override = RolePermissionOverride::getPluginOverride($pluginSlug, $menuKey);

            if ($override) {
                return [
                    'access_roles' => $override->access_roles ?? $default['access_roles'],
                    'view_roles' => $override->view_roles ?? $default['view_roles'],
                    'is_overridden' => true,
                    'default_access_roles' => $default['access_roles'],
                    'default_view_roles' => $default['view_roles'],
                ];
            }

            return [
                'access_roles' => $default['access_roles'],
                'view_roles' => $default['view_roles'],
                'is_overridden' => false,
                'default_access_roles' => $default['access_roles'],
                'default_view_roles' => $default['view_roles'],
            ];
        });
    }

    /**
     * Resolve a plugin's roles.php path.
     *
     * The canonical location matches `plugins/CLAUDE.md`, `PLUGIN-API.md`,
     * and the `declares.configs.roles` declaration verified by
     * `DeclaresVerifier` / `PluginManifestSyncService`. Returns null when
     * the file does not exist.
     */
    public static function resolvePluginRolesPath(string $pluginSlug): ?string
    {
        // The file this resolves to is `require`d by getPluginDefault(),
        // and the name reaches here from the role-permission form, whose
        // `plugin_permissions` keys are whatever the request carried. A
        // name that is not an extension directory has no file to find, so
        // it answers "no definition" rather than raising -- the caller
        // already treats null as "this plugin declares nothing", which
        // fails closed to ADMIN.
        if (! ExtensionDirectories::isInstalledName($pluginSlug)
            || str_contains($pluginSlug, '/')
            || str_contains($pluginSlug, '\\')) {
            return null;
        }

        $path = PluginHelper::pluginsPath($pluginSlug).'/config/admin/roles.php';

        return file_exists($path) ? $path : null;
    }

    /**
     * Whether the plugin actually declares a permission for this menu key.
     *
     * getPluginEffective() substitutes ADMIN/ADMIN when a key is undeclared,
     * so its return value cannot distinguish "the plugin granted this to
     * ADMIN" from "the plugin said nothing". Callers that need to walk a
     * dotted key from most specific to least -- EnsurePluginAdminAccess does
     * exactly that -- have to know which ancestor carries a real declaration.
     *
     * @param  string  $pluginSlug  Plugin DIRECTORY name (e.g. DixlaseSEO), not
     *                              the kebab slug: resolvePluginRolesPath()
     *                              reads plugins/{$pluginSlug}/config/admin/roles.php.
     */
    public static function hasPluginDefinition(string $pluginSlug, string $menuKey): bool
    {
        return self::getPluginDefault($pluginSlug, $menuKey) !== null;
    }

    /**
     * The declared key that answers for this menu key, or null.
     *
     * getPluginDefault() answers for a longer key with the first node on the
     * way that carries access_roles and has no children: `seo.sitemap.update`
     * gets the roles declared under `seo.sitemap`. Overrides are saved under
     * the declared key, so a caller that reads the override for a route has
     * to ask with that key, not with the route's own. This walks the same
     * path as getDefaultFromNestedArray() and returns the part it consumed.
     *
     * @param  string  $pluginSlug  Plugin DIRECTORY name, as for hasPluginDefinition().
     */
    public static function resolvePluginDefinitionKey(string $pluginSlug, string $menuKey): ?string
    {
        if (isset(self::$pluginPermissions[$pluginSlug][$menuKey])) {
            return $menuKey;
        }

        $pluginRolesPath = self::resolvePluginRolesPath($pluginSlug);
        if ($pluginRolesPath === null) {
            return null;
        }

        $pluginRoles = require $pluginRolesPath;
        $permissions = $pluginRoles['permissions'] ?? [];

        $parts = explode('.', $menuKey);
        $lastIndex = array_key_last($parts);
        $current = $permissions;

        foreach ($parts as $index => $part) {
            if (! is_array($current) || ! isset($current[$part])) {
                return null;
            }

            $node = $current[$part];

            // Same order as getDefaultFromNestedArray(): descend into
            // children while segments remain, otherwise a node with
            // access_roles answers for the rest of the key.
            if ($index !== $lastIndex && isset($node['children'])) {
                $current = $node['children'];

                continue;
            }

            if (isset($node['access_roles'])) {
                return implode('.', array_slice($parts, 0, $index + 1));
            }

            $current = $node['children'] ?? $node;
        }

        return is_array($current) && isset($current['access_roles']) ? $menuKey : null;
    }

    /**
     * Get plugin default permission (supports nested structure)
     */
    protected static function getPluginDefault(string $pluginSlug, string $menuKey): ?array
    {
        if (isset(self::$pluginPermissions[$pluginSlug][$menuKey])) {
            return self::$pluginPermissions[$pluginSlug][$menuKey];
        }

        $pluginRolesPath = self::resolvePluginRolesPath($pluginSlug);
        if ($pluginRolesPath !== null) {
            $pluginRoles = require $pluginRolesPath;
            $permissions = $pluginRoles['permissions'] ?? [];

            return self::getDefaultFromNestedArray($permissions, $menuKey);
        }

        return null;
    }

    /**
     * Get permission from nested array using dot notation key
     */
    protected static function getDefaultFromNestedArray(array $permissions, string $menuKey): ?array
    {
        $parts = explode('.', $menuKey);
        $lastIndex = array_key_last($parts);

        $current = $permissions;
        foreach ($parts as $index => $part) {
            if (! is_array($current)) {
                return null;
            }

            if (! isset($current[$part])) {
                return null;
            }

            $node = $current[$part];

            // A node can be a route in its own right AND the parent of
            // sub-actions that need different roles -- a trash screen an
            // editor may open, holding a permanent-delete action only an
            // admin may run. While key segments remain, descend into
            // children instead of answering with this node. Returning here
            // would hand the parent's roles to every sub-action, and the
            // config would read as if it restricted them while it did not.
            if ($index !== $lastIndex && isset($node['children'])) {
                $current = $node['children'];

                continue;
            }

            // If access_roles exists, it's a permission definition
            if (isset($node['access_roles'])) {
                return $node;
            }
            // If children exists, go deeper
            if (isset($node['children'])) {
                $current = $node['children'];

                continue;
            }
            // Otherwise, go to next level
            $current = $node;
        }

        // Finally, if access_roles exists, it's a permission definition
        if (is_array($current) && isset($current['access_roles'])) {
            return $current;
        }

        return null;
    }

    /**
     * Get all Core permission definitions (default + override merged)
     * Return preserving nested structure
     */
    public static function getAllCorePermissions(): array
    {
        $cacheKey = CacheKey::core(self::CACHE_DOMAIN, 'all');

        return Cache::remember($cacheKey, self::CACHE_TTL, function () {
            $defaults = config('roles.permissions', []);
            $overrides = RolePermissionOverride::getAllCoreOverrides()->keyBy('menu_key');

            return self::mergePermissionsWithOverrides($defaults, $overrides);
        });
    }

    /**
     * Get all Core permission definitions in flat format (default + override merged)
     * Keys are in dot notation (e.g., settings.base.index)
     */
    public static function getAllCorePermissionsFlat(): array
    {
        $cacheKey = CacheKey::core(self::CACHE_DOMAIN, 'all-flat');

        return Cache::remember($cacheKey, self::CACHE_TTL, function () {
            $defaults = config('roles.permissions', []);
            $overrides = RolePermissionOverride::getAllCoreOverrides()->keyBy('menu_key');

            $flat = [];
            self::flattenPermissions($defaults, '', $flat);

            $result = [];
            foreach ($flat as $menuKey => $default) {
                $override = $overrides->get($menuKey);

                $result[$menuKey] = [
                    'access_roles' => $override?->access_roles ?? $default['access_roles'],
                    'view_roles' => $override?->view_roles ?? $default['view_roles'],
                    'is_overridden' => $override !== null,
                    'default_access_roles' => $default['access_roles'],
                    'default_view_roles' => $default['view_roles'],
                ];
            }

            return $result;
        });
    }

    /**
     * Flatten nested permission definitions
     */
    protected static function flattenPermissions(array $permissions, string $prefix, array &$result): void
    {
        foreach ($permissions as $key => $value) {
            $fullKey = $prefix ? "{$prefix}.{$key}" : $key;

            if (isset($value['access_roles'])) {
                // Permission definition
                $result[$fullKey] = $value;
            }

            if (isset($value['children'])) {
                // Recursively process child elements
                self::flattenPermissions($value['children'], $fullKey, $result);
            }
        }
    }

    /**
     * Merge overrides into nested permission definitions
     */
    protected static function mergePermissionsWithOverrides(array $permissions, $overrides, string $prefix = ''): array
    {
        $result = [];

        foreach ($permissions as $key => $value) {
            $fullKey = $prefix ? "{$prefix}.{$key}" : $key;

            if (isset($value['access_roles'])) {
                // Permission definition
                $override = $overrides->get($fullKey);
                $result[$key] = [
                    'access_roles' => $override?->access_roles ?? $value['access_roles'],
                    'view_roles' => $override?->view_roles ?? $value['view_roles'],
                    'is_overridden' => $override !== null,
                    'default_access_roles' => $value['access_roles'],
                    'default_view_roles' => $value['view_roles'],
                ];

                // Recursively process if children exist
                if (isset($value['children'])) {
                    $result[$key]['children'] = self::mergePermissionsWithOverrides(
                        $value['children'],
                        $overrides,
                        $fullKey
                    );
                }
            } elseif (isset($value['children'])) {
                // Only children without permission definition
                $result[$key] = [
                    'children' => self::mergePermissionsWithOverrides(
                        $value['children'],
                        $overrides,
                        $fullKey
                    ),
                ];
            }
        }

        return $result;
    }

    /**
     * Get all plugin permission definitions (default + override merged)
     * Return preserving nested structure
     */
    public static function getAllPluginPermissions(string $pluginSlug): array
    {
        $cacheKey = CacheKey::plugin($pluginSlug, self::CACHE_DOMAIN, 'all');

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($pluginSlug) {
            // Get default permissions for plugin
            $defaults = self::$pluginPermissions[$pluginSlug] ?? [];

            $pluginRolesPath = self::resolvePluginRolesPath($pluginSlug);
            if ($pluginRolesPath !== null) {
                $pluginRoles = require $pluginRolesPath;
                $defaults = array_merge_recursive($defaults, $pluginRoles['permissions'] ?? []);
            }

            $overrides = RolePermissionOverride::getAllPluginOverrides($pluginSlug)->keyBy('menu_key');

            return self::mergePermissionsWithOverrides($defaults, $overrides);
        });
    }

    /**
     * Get all plugin permission definitions in flat format (default + override merged)
     * Keys are in dot notation (e.g., pages.index)
     */
    public static function getAllPluginPermissionsFlat(string $pluginSlug): array
    {
        $cacheKey = CacheKey::plugin($pluginSlug, self::CACHE_DOMAIN, 'all-flat');

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($pluginSlug) {
            // Get default permissions for plugin
            $defaults = self::$pluginPermissions[$pluginSlug] ?? [];

            $pluginRolesPath = self::resolvePluginRolesPath($pluginSlug);
            if ($pluginRolesPath !== null) {
                $pluginRoles = require $pluginRolesPath;
                $defaults = array_merge_recursive($defaults, $pluginRoles['permissions'] ?? []);
            }

            $overrides = RolePermissionOverride::getAllPluginOverrides($pluginSlug)->keyBy('menu_key');

            $flat = [];
            self::flattenPermissions($defaults, '', $flat);

            $result = [];
            foreach ($flat as $menuKey => $default) {
                $override = $overrides->get($menuKey);

                $result[$menuKey] = [
                    'access_roles' => $override?->access_roles ?? $default['access_roles'],
                    'view_roles' => $override?->view_roles ?? $default['view_roles'],
                    'is_overridden' => $override !== null,
                    'default_access_roles' => $default['access_roles'],
                    'default_view_roles' => $default['view_roles'],
                ];
            }

            return $result;
        });
    }

    /**
     * Get permission definitions for all plugins
     */
    public static function getAllPluginsPermissions(): array
    {
        $result = [];

        // Register in memory
        foreach (array_keys(self::$pluginPermissions) as $pluginSlug) {
            $result[$pluginSlug] = self::getAllPluginPermissions($pluginSlug);
        }

        foreach (self::enabledPluginDirectories() as $pluginSlug) {
            if (isset($result[$pluginSlug])) {
                continue;
            }
            if (self::resolvePluginRolesPath($pluginSlug) !== null) {
                $result[$pluginSlug] = self::getAllPluginPermissions($pluginSlug);
            }
        }

        return $result;
    }

    /**
     * Directory names of the installed plugins.
     *
     * Only directories with a row in `plugins` qualify. A directory that was
     * uploaded but not installed yet (pending-install marker), one that has
     * no row at all, and a move-aside copy (Foo.stale.*, Foo.bak) are
     * skipped: none of them has passed the pre-install scan.
     *
     * **This is not the list to load configuration from.** Reading a
     * plugin's roles.php or navigation.php means `require`-ing its PHP, and
     * an installed plugin may be disabled. Use enabledPluginDirectories()
     * for that.
     *
     * @return list<string>
     */
    public static function installedPluginDirectories(?string $pluginsPath = null): array
    {
        return self::pluginDirectories($pluginsPath, onlyEnabled: false);
    }

    /**
     * Directory names of the enabled plugins, whose config may be loaded.
     *
     * Disabling a plugin has to stop its code from running. Its roles.php and
     * navigation.php are PHP files loaded with `require`, so a list that
     * ignored the enabled state would keep executing a plugin the operator
     * disabled -- which operators do precisely when they distrust one (#634).
     *
     * @return list<string>
     */
    public static function enabledPluginDirectories(?string $pluginsPath = null): array
    {
        return self::pluginDirectories($pluginsPath, onlyEnabled: true);
    }

    /**
     * @return list<string>
     */
    private static function pluginDirectories(?string $pluginsPath, bool $onlyEnabled): array
    {
        $pluginsPath ??= PluginHelper::pluginsPath();
        if (! is_dir($pluginsPath)) {
            return [];
        }

        $query = Plugin::query();
        if ($onlyEnabled) {
            $query->whereNotNull('enabled_at');
        }

        $directories = [];
        foreach ($query->pluck('directory') as $directory) {
            if (! is_string($directory) || $directory === '' || ! ExtensionDirectories::isInstalledName($directory)) {
                continue;
            }

            $path = $pluginsPath.'/'.$directory;
            if (! is_dir($path) || ComposerLocalManifest::isPendingInstall($path)) {
                continue;
            }

            $directories[] = $directory;
        }

        sort($directories);

        return array_values(array_unique($directories));
    }

    /**
     * Check if user can access menu (Core feature)
     */
    public static function canAccess(string $menuKey, MemberRole $userRole): bool
    {
        if ($userRole === MemberRole::SUPER_ADMIN) {
            return true;
        }

        $effective = self::getEffective($menuKey);

        if ($effective === null) {
            // If no permission definition exists, check child item permissions
            $allPermissions = self::getAllCorePermissionsFlat();

            foreach ($allPermissions as $key => $permission) {
                if (str_starts_with($key, $menuKey.'.')) {
                    if ($userRole->value >= $permission['access_roles']) {
                        return true;
                    }
                }
            }

            return false;
        }

        return $userRole->value >= $effective['access_roles'];
    }

    /**
     * Check if user can view menu (Core feature)
     */
    public static function canView(string $menuKey, MemberRole $userRole): bool
    {
        if ($userRole === MemberRole::SUPER_ADMIN) {
            return true;
        }

        $effective = self::getEffective($menuKey);

        if ($effective === null) {
            // If no permission definition exists, check child item permissions
            $allPermissions = self::getAllCorePermissionsFlat();

            foreach ($allPermissions as $key => $permission) {
                if (str_starts_with($key, $menuKey.'.')) {
                    if ($userRole->value >= $permission['view_roles']) {
                        return true;
                    }
                }
            }

            return false;
        }

        return $userRole->value >= $effective['view_roles'];
    }

    /**
     * Check if user can access plugin menu
     *
     * @param  Member|null  $member  When given, an override of the member's
     *                               custom role decides before the role does
     */
    public static function canAccessPlugin(string $pluginSlug, string $menuKey, MemberRole $userRole, ?Member $member = null): bool
    {
        if ($userRole === MemberRole::SUPER_ADMIN) {
            return true;
        }

        $override = $member !== null
            ? CustomRolePermissionResolver::pluginOverrideFor($member, $pluginSlug, $menuKey)
            : null;
        if ($override !== null) {
            return $override === PermissionGrantType::Grant;
        }

        $effective = self::getPluginEffective($pluginSlug, $menuKey);

        if ($effective === null) {
            // If no default exists, accessible by ADMIN or higher
            return $userRole->value >= MemberRole::ADMIN->value;
        }

        return $userRole->value >= $effective['access_roles'];
    }

    /**
     * Check if user can view plugin menu
     *
     * @param  Member|null  $member  When given, an override of the member's
     *                               custom role decides before the role does
     */
    public static function canViewPlugin(string $pluginSlug, string $menuKey, MemberRole $userRole, ?Member $member = null): bool
    {
        if ($userRole === MemberRole::SUPER_ADMIN) {
            return true;
        }

        $override = $member !== null
            ? CustomRolePermissionResolver::pluginOverrideFor($member, $pluginSlug, $menuKey)
            : null;
        if ($override !== null) {
            return $override === PermissionGrantType::Grant;
        }

        $effective = self::getPluginEffective($pluginSlug, $menuKey);

        if ($effective === null) {
            return $userRole->value >= MemberRole::ADMIN->value;
        }

        return $userRole->value >= $effective['view_roles'];
    }

    /**
     * Clear cache
     */
    public static function clearCache(): void
    {
        // Clear Core permission cache (flatten and get all keys)
        $corePermissions = config('roles.permissions', []);
        $flat = [];
        self::flattenPermissions($corePermissions, '', $flat);

        foreach (array_keys($flat) as $menuKey) {
            Cache::forget(CacheKey::core(self::CACHE_DOMAIN, $menuKey));
        }
        Cache::forget(CacheKey::core(self::CACHE_DOMAIN, 'all'));
        Cache::forget(CacheKey::core(self::CACHE_DOMAIN, 'all-flat'));

        // Clear plugin permission cache
        foreach (array_keys(self::$pluginPermissions) as $pluginSlug) {
            // Clear entire plugin cache
            Cache::forget(CacheKey::plugin($pluginSlug, self::CACHE_DOMAIN, 'all'));

            // Clear cache for individual plugin menu keys
            $pluginPerms = self::$pluginPermissions[$pluginSlug] ?? [];
            $pluginFlat = [];
            self::flattenPermissions($pluginPerms, '', $pluginFlat);

            foreach (array_keys($pluginFlat) as $menuKey) {
                Cache::forget(CacheKey::plugin($pluginSlug, self::CACHE_DOMAIN, $menuKey));
            }
        }
    }

    /**
     * Clear cache for specific menu key
     */
    public static function clearMenuCache(string $menuKey, ?string $pluginSlug = null): void
    {
        if ($pluginSlug) {
            Cache::forget(CacheKey::plugin($pluginSlug, self::CACHE_DOMAIN, $menuKey));
            Cache::forget(CacheKey::plugin($pluginSlug, self::CACHE_DOMAIN, 'all'));
            Cache::forget(CacheKey::plugin($pluginSlug, self::CACHE_DOMAIN, 'all-flat'));
        } else {
            Cache::forget(CacheKey::core(self::CACHE_DOMAIN, $menuKey));
            Cache::forget(CacheKey::core(self::CACHE_DOMAIN, 'all'));
            Cache::forget(CacheKey::core(self::CACHE_DOMAIN, 'all-flat'));
        }
    }

    /**
     * Get list of registered plugin slugs
     */
    public static function getRegisteredPlugins(): array
    {
        return array_keys(self::$pluginPermissions);
    }
}
