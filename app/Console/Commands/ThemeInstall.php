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

namespace App\Console\Commands;

use App\Console\Traits\BuildsExtensionAssets;
use App\Console\Traits\EnforcesExtensionRequirements;
use App\Console\Traits\GuardsExtensionActivation;
use App\Console\Traits\RecordsExtensionOperation;
use App\Helpers\ComposerLocalHelper;
use App\Models\ExtensionSource;
use App\Models\Theme;
use App\Services\Extension\ExtensionDownloadFreshness;
use App\Services\Extension\ExtensionScanPolicy;
use App\Services\Extension\ExtensionSourceManager;
use App\Services\Extension\ExtensionSourceSidecar;
use App\Services\Extension\ExtensionUpdateRecorder;
use App\Services\ExtensionOperationService;
use App\Services\ThemeMigrator;
use App\Support\ComposerLocalManifest;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class ThemeInstall extends Command
{
    use BuildsExtensionAssets;
    use EnforcesExtensionRequirements;
    use GuardsExtensionActivation;
    use RecordsExtensionOperation;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dls:theme:install {themeName : The directory name of the theme to install} {--force : Force reinstall even if already registered} {--build : Force a front-end asset rebuild even when compiled assets already exist} {--skip-build : Skip the npm install / build step entirely} {--source= : ID of the extension source to link the theme to, for a theme placed on disk by hand (git clone) rather than downloaded from a source} {--applied-by= : Member id recorded as the actor (the admin screen passes it; CLI runs record none)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install a theme into the database';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(ExtensionSourceSidecar $sidecar)
    {
        $themeName = $this->argument('themeName');
        $themeDirName = Str::studly($themeName);
        $themeDir = base_path('themes/'.$themeDirName);

        // Check if theme directory exists
        if (! file_exists($themeDir)) {
            $this->error(__('admin/command/theme-install.theme_not_found', ['themeName' => $themeName]));

            return Command::FAILURE;
        }

        // Check if theme is already registered
        $slug = Theme::resolveSlug($themeDirName);
        $exists = Theme::where('slug', $slug)->exists();

        if ($exists && ! $this->option('force')) {
            $this->error(__('admin/command/theme-install.already_registered', ['themeName' => $themeName]));

            return Command::FAILURE;
        }

        // Server-side gate, the one the admin install and dls:plugin:install
        // run: under a preset that requires a scan, a theme whose health check
        // resolves to Blocked is not installed. It runs before anything of the
        // theme executes, since an install runs its migrations and seeders
        // (issue #1495). A plain install does not enable the theme, so only a
        // block stops it; dls:theme:switch asks for the rest.
        if (ExtensionScanPolicy::isScanRequired()
            && ! $this->passesActivationGate('theme', $slug, $themeDirName, 'installed', (bool) $this->option('force'), requireConfirmation: false)) {
            return Command::FAILURE;
        }

        // If --force option is specified, only run migrations and seeders
        if ($exists && $this->option('force')) {
            $this->info('Theme already registered. Running migrations and seeders only...');

            // A registered theme is otherwise never re-linked, so --source
            // here is the way to point it at a source again (for example
            // after the one it was installed from was removed).
            if ($this->option('source') !== null) {
                $sourceId = (int) $this->option('source');
                $source = ExtensionSource::query()->find($sourceId);
                if ($source === null) {
                    $this->error("Extension source #{$sourceId} does not exist (see dls:source:list).");

                    return Command::FAILURE;
                }

                $linkage = app(ExtensionSourceManager::class)->resolveSourceLinkage($source, $slug, 'theme');
                Theme::where('slug', $slug)->update([
                    'source_id' => $linkage['source_id'],
                    'source_repo' => $linkage['source_repo'],
                    'installed_from_url' => $linkage['installed_from_url'],
                    'installation_method' => $linkage['installation_method'],
                ]);
                $this->info("Theme linked to extension source #{$sourceId}.");
            }

            // Run migrations
            $migrationPath = base_path("themes/{$themeDirName}/database/migrations");

            if (file_exists($migrationPath) && is_dir($migrationPath)) {
                try {
                    $migrator = new ThemeMigrator(
                        app(Filesystem::class),
                        app(ConnectionResolverInterface::class),
                        'theme_migrations',
                        $slug
                    );
                    $migrator->migrate($themeDirName);
                    $this->info('Theme migrations executed successfully');
                } catch (\Exception $e) {
                    $this->warn('Failed to execute theme migrations: '.$e->getMessage());
                }
            }

            // Run seeders
            try {
                $seederClass = "Themes\\{$themeDirName}\\Database\\Seeders\\DatabaseSeeder";

                if (class_exists($seederClass)) {
                    $seeder = new $seederClass();
                    $seeder->setCommand($this);
                    $seeder->run();
                    $this->info('Theme seeder executed successfully');
                }
            } catch (\Exception $e) {
                $this->warn('Failed to execute theme seeder: '.$e->getMessage());
            }

            // Rebuild assets too so a forced reinstall picks up any source
            // changes that landed since the last install.
            $this->buildExtensionAssets($themeDir, $this->resolveAssetBuildMode());
            $this->call('dls:theme:symlink', [
                'action' => 'create',
                'theme' => $themeDirName,
            ]);

            $this->info('Theme migrations and seeders completed.');

            // A reinstall over the registered row, recorded as an install
            // the way the admin panel always has.
            $existing = Theme::where('slug', $slug)->firstOrFail();
            $this->recordExtensionOperation(ExtensionOperationService::TYPE_THEME, ExtensionOperationService::OPERATION_INSTALLED, $existing, [
                'name' => $existing->name,
                'slug' => $existing->slug,
                'version' => $existing->version,
                'health_status' => $this->extensionHealthStatus(ExtensionOperationService::TYPE_THEME, (string) $existing->slug, rescan: true),
            ]);
            ExtensionUpdateRecorder::installed($existing, $this->appliedById());

            return Command::SUCCESS;
        }

        // Read theme information (in order: theme.json → composer.json → default values)
        $themeJsonPath = "{$themeDir}/theme.json";
        $composerPath = "{$themeDir}/composer.json";

        $displayName = null;
        $packageName = null;
        $composerName = null;
        $namespace = null;
        $description = null;
        $license = null;
        $author = null;
        $email = null;
        $web = null;
        $version = '1.0.0';

        // 1. Read from theme.json (highest priority)
        if (file_exists($themeJsonPath)) {
            $themeData = json_decode(file_get_contents($themeJsonPath), true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $displayName = $themeData['name'] ?? null;
                $packageName = $themeData['package_name'] ?? null;
                $namespace = $themeData['namespace'] ?? null;
                $description = $themeData['description'] ?? null;
                if (is_array($description)) {
                    $description = $description['en'] ?? $description['ja'] ?? null;
                }
                $license = $themeData['license'] ?? null;
                $author = $themeData['author'] ?? null;
                $email = $themeData['email'] ?? null;
                $web = $themeData['url'] ?? $themeData['homepage'] ?? $themeData['web'] ?? null;
                $version = $themeData['version'] ?? '1.0.0';
            }
        }

        // The manifest's requires.dixlase / requires.php (dixlase-core#473).
        // Not overridable: the theme says it will not work on this site.
        $requirementRefusal = $this->unmetRequirementMessage(is_array($themeData ?? null) ? $themeData : [], $themeName, 'installed');
        if ($requirementRefusal !== null) {
            $this->error($requirementRefusal);

            return Command::FAILURE;
        }

        // 2. Fallback to composer.json
        if (file_exists($composerPath)) {
            $composerData = json_decode(file_get_contents($composerPath), true);
            if (json_last_error() === JSON_ERROR_NONE) {
                // Get display-name from extra.dixlase
                $displayName = $displayName ?? $composerData['extra']['dixlase']['display-name'] ?? null;
                $composerName = $composerData['name'] ?? null;
                $packageName = $packageName ?? $composerName;

                // Get namespace from autoload in composer.json
                if (! $namespace && isset($composerData['autoload']['psr-4'])) {
                    $namespace = array_key_first($composerData['autoload']['psr-4']);
                    $namespace = rtrim($namespace, '\\');
                }

                $description = $description ?? $composerData['description'] ?? null;
                $license = $license ?? $composerData['license'] ?? null;

                // Get information from authors array
                if (! $author && isset($composerData['authors']) && is_array($composerData['authors']) && count($composerData['authors']) > 0) {
                    $author = $composerData['authors'][0]['name'] ?? null;
                    $email = $email ?? $composerData['authors'][0]['email'] ?? null;
                    $web = $web ?? $composerData['authors'][0]['homepage'] ?? null;
                }

                // Get version from extra.dixlase.version, or use root version if not present
                if ($version === '1.0.0') {
                    $version = $composerData['extra']['dixlase']['version'] ?? $composerData['version'] ?? '1.0.0';
                }
            }
        }

        // Set default values
        $displayName = $displayName ?? $themeDirName;
        $namespace = $namespace ?? "Themes\\{$themeDirName}";

        // Check for theme settings page
        $hasSettings = file_exists("{$themeDir}/app/Http/Controllers/Admin/Settings/Themes/ThemeSettingsController.php");

        // Register the theme
        $slug = Theme::resolveSlug($themeDirName);

        // Link the theme to the source it can be updated from: an
        // explicit --source, then the sidecar the admin add page left
        // next to theme.json, then the official-source default for an
        // official-vendor package. See PluginInstall for the plugin
        // twin of this block.
        $sourceId = $this->option('source') !== null ? (int) $this->option('source') : null;
        $download = $sidecar->read($themeDir);
        $linkage = app(ExtensionSourceManager::class)->resolveInstallLinkage(
            $slug,
            'theme',
            $sourceId,
            $download,
            $packageName,
            $composerName,
        );

        // A download older than its source's latest release is still
        // installed (the operator may want exactly this version), but not
        // silently (dixlase-core#456).
        $freshness = app(ExtensionDownloadFreshness::class);
        $newer = $freshness->newerRelease('theme', $themeDirName, $slug, $version);
        if ($newer !== null) {
            $this->warn(__('admin/command/theme-install.stale_download', [
                'latest' => $newer,
                'slug' => $slug,
                'version' => $version,
            ]));
        }

        $theme = Theme::create([
            'name' => $displayName,
            'package_name' => $packageName,
            'directory' => $themeDirName,
            'slug' => $slug,
            'namespace' => $namespace,
            'description' => $description,
            'license' => $license,
            'author' => $author,
            'email' => $email,
            'url' => $web,
            'version' => $version,
            'has_settings' => $hasSettings,
            'source_id' => $linkage['source_id'] ?? null,
            'source_repo' => $linkage['source_repo'] ?? null,
            'installed_from_url' => $linkage['installed_from_url'] ?? null,
            'installation_method' => $linkage['installation_method'] ?? null,
            // Shows the update badge now rather than after the next update
            // check (#486); see PluginInstall.
            'available_version' => $freshness->availableVersionToRecord($newer, $download, $linkage),
            'installed_at' => now(),
        ]);
        $sidecar->delete($themeDir);

        // Installing is the point where the theme's autoload.files may run.
        ComposerLocalManifest::clearPendingInstall($themeDir);

        // Update composer.local.json
        ComposerLocalHelper::syncAutoload();
        $this->info('Updated composer.local.json');

        // Run migrations (using ThemeMigrator)
        $migrationPath = base_path("themes/{$themeDirName}/database/migrations");

        if (file_exists($migrationPath) && is_dir($migrationPath)) {
            try {
                $migrator = new ThemeMigrator(
                    app(Filesystem::class),
                    app(ConnectionResolverInterface::class),
                    'theme_migrations',
                    $slug
                );
                $migrator->migrate($themeDirName);
                $this->info('Theme migrations executed successfully');
            } catch (\Exception $e) {
                \Log::error('ThemeInstall: Migration failed', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                $this->warn('Failed to execute theme migrations: '.$e->getMessage());
            }
        }

        // Run seeders
        try {
            $seederClass = "Themes\\{$themeDirName}\\Database\\Seeders\\DatabaseSeeder";

            if (class_exists($seederClass)) {
                $seeder = new $seederClass();
                // Set command instance
                $seeder->setCommand($this);
                $seeder->run();
                $this->info('Theme seeder executed successfully');
            }
        } catch (\Exception $e) {
            $this->warn('Failed to execute theme seeder: '.$e->getMessage());
        }

        // Build front-end assets and link them into public/ so the rendered
        // pages can resolve theme JS/CSS. Without this step, freshly
        // installed themes throw Alpine "is not defined" errors and serve
        // unstyled pages until the operator runs the build by hand.
        $this->buildExtensionAssets($themeDir);
        $this->call('dls:theme:symlink', [
            'action' => 'create',
            'theme' => $themeDirName,
        ]);

        // Backfill any settings defaults the theme declares via
        // ProvidesSettingsDefaultsInterface. On a fresh install this is
        // typically a no-op (the theme's own DatabaseSeeder above already
        // filled the table) but the contract makes install / update
        // symmetric, and covers re-installs / --force where the seeder
        // was skipped or the table was hand-modified. Idempotent by design.
        $sync = app(\App\Services\Extension\ExtensionSettingsDefaultsSync::class)
            ->syncForExtension($themeDir, 'theme');
        if ($sync['synced_keys'] !== []) {
            $this->line(sprintf(
                'Settings defaults synced into %s: %d key(s).',
                $sync['table'],
                count($sync['synced_keys']),
            ));
        }

        // Discard any Blade views compiled against a prior version of this
        // theme (relevant for re-install / --force re-install where the
        // .blade.php files were replaced). Update / rollback paths clear the
        // view cache too — this keeps install consistent with them.
        // Paired with view:cache in CompiledViewCacheRebuilder so the next
        // request does not write to storage/framework/views/ mid-navigation
        // (Vite cancels the navigation in dev — see the helper's class docblock).
        \App\Services\View\CompiledViewCacheRebuilder::rebuild();

        $this->recordExtensionOperation(ExtensionOperationService::TYPE_THEME, ExtensionOperationService::OPERATION_INSTALLED, $theme, [
            'name' => $theme->name,
            'slug' => $theme->slug,
            'version' => $theme->version,
            'health_status' => $this->extensionHealthStatus(ExtensionOperationService::TYPE_THEME, (string) $theme->slug, rescan: true),
        ]);

        // The first version-history row. Written here rather than in the
        // admin controller so a CLI install records it too.
        ExtensionUpdateRecorder::installed($theme, $this->appliedById());

        $this->info(__('admin/command/theme-install.registered', ['themeName' => $themeName]));
        $this->info(__('admin/command/theme-install.enable_help', ['themeName' => $themeName]));

        return Command::SUCCESS;
    }

    /**
     * The member id the admin screen passes with --applied-by; none for a CLI run.
     */
    private function appliedById(): ?int
    {
        $id = $this->option('applied-by');

        return is_numeric($id) ? (int) $id : null;
    }
}
