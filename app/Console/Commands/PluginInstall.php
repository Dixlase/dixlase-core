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
use App\Console\Traits\PluginManagementTrait;
use App\Console\Traits\RecordsExtensionOperation;
use App\Helpers\ComposerLocalHelper;
use App\Models\Plugin;
use App\Services\Extension\ExtensionAuditScope;
use App\Services\Extension\ExtensionDownloadFreshness;
use App\Services\Extension\ExtensionRefusalReport;
use App\Services\Extension\ExtensionScanPolicy;
use App\Services\Extension\ExtensionSourceManager;
use App\Services\Extension\ExtensionSourceSidecar;
use App\Services\Extension\ExtensionUpdateRecorder;
use App\Services\ExtensionOperationService;
use App\Services\Licensing\LicenseCompatibilityChecker;
use App\Services\Plugin\ComposerRequirePolicy;
use App\Services\PluginMigrator;
use App\Support\ComposerLocalManifest;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PluginInstall extends Command
{
    use BuildsExtensionAssets;
    use EnforcesExtensionRequirements;
    use GuardsExtensionActivation;
    use PluginManagementTrait;
    use RecordsExtensionOperation;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dls:plugin:install {pluginName : The name of the plugin to install} {--enable : Enable the plugin after installation} {--force : Skip the license-compatibility guard and install even when the manifest license is refused or missing; with --enable, also proceed when the health check asks for confirmation (a blocked plugin is still refused)} {--build : Force a front-end asset rebuild even when compiled assets already exist} {--skip-build : Skip the npm install / build step entirely} {--source= : ID of the extension source to link the plugin to, for a plugin placed on disk by hand (git clone) rather than by dls:plugin:download --extract} {--applied-by= : Member id recorded as the actor (the admin screen passes it; CLI runs record none)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install a plugin: register it in the database, run its migrations and update autoload';

    /**
     * Execute the console command.
     */
    public function handle(LicenseCompatibilityChecker $licenseChecker, ExtensionSourceSidecar $sidecar)
    {
        //
        $pluginName = $this->argument('pluginName');
        $pluginPath = base_path('plugins/'.$pluginName);
        $pluginJsonPath = $pluginPath.'/plugin.json';
        $composerPath = $pluginPath.'/composer.json';

        if (! File::exists($pluginPath)) {
            $this->error(__('admin/command/plugin.not_exists'));

            return;
        }

        // Read plugin information (priority: plugin.json → composer.json → default values)
        $version = '1.0.0';
        $description = null;
        $license = null;
        $author = null;
        $email = null;
        $web = null;
        $packageName = null;
        $composerName = null;
        $namespace = null;
        $slug = Str::slug(Str::headline($pluginName), '-');

        // 1. Read from plugin.json (highest priority)
        if (File::exists($pluginJsonPath)) {
            $pluginData = json_decode(File::get($pluginJsonPath), true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $packageName = $pluginData['package_name'] ?? $pluginData['name'] ?? null;
                $description = $pluginData['description'] ?? null;
                if (is_array($description)) {
                    $description = $description['en'] ?? $description['ja'] ?? null;
                }
                $license = $pluginData['license'] ?? null;
                $author = $pluginData['author'] ?? null;
                $email = $pluginData['email'] ?? null;
                $web = $pluginData['url'] ?? $pluginData['homepage'] ?? $pluginData['web'] ?? null;
                $version = $pluginData['version'] ?? '1.0.0';
                $slug = $pluginData['slug'] ?? $slug;
                $declaredNamespace = $pluginData['namespace'] ?? null;
                if (is_string($declaredNamespace) && trim($declaredNamespace, '\\') !== '') {
                    $namespace = trim($declaredNamespace, '\\');
                }
            }
        }

        // 2. Fallback to composer.json
        if (File::exists($composerPath)) {
            $composerData = json_decode(File::get($composerPath), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error(__('admin/command/plugin-install.composer_parse_error', [
                    'error' => json_last_error_msg(),
                ]));

                return;
            }

            $composerName = $composerData['name'] ?? null;
            $packageName = $packageName ?? $composerName;
            $description = $description ?? $composerData['description'] ?? null;
            $license = $license ?? $composerData['license'] ?? null;

            if ($version === '1.0.0') {
                $version = $composerData['version'] ?? '1.0.0';
            }

            // Get author information
            if (! $author) {
                $authors = $composerData['authors'] ?? [];
                $firstAuthor = $authors[0] ?? [];
                $author = $firstAuthor['name'] ?? null;
                $email = $email ?? $firstAuthor['email'] ?? null;
                $web = $web ?? $firstAuthor['homepage'] ?? null;
            }

            $slug = $slug ?? $composerData['extra']['slug'] ?? Str::slug(Str::headline($pluginName), '-');
        }

        // License compatibility guard
        // ---------------------------
        // Evaluate the manifest's `license` field against the SPDX whitelist
        // in config/licensing.php. The guard:
        //   - fails when the field is missing, malformed, or explicitly refused
        //     (use --force to override; the install's audit entry then
        //     carries the refusal reason)
        //   - prints a soft warning on unknown SPDX values and continues
        //   - is silent on accepted values
        $licenseVerdict = $licenseChecker->evaluateForInstall($license);
        $force = (bool) $this->option('force');

        if ($licenseVerdict['verdict'] === LicenseCompatibilityChecker::VERDICT_FAIL) {
            $this->error(sprintf(
                "Plugin install refused: %s\n  status: %s\n  license: %s",
                $licenseVerdict['reason'] ?? 'License is not accepted by this Dixlase install.',
                $licenseVerdict['status'],
                $licenseVerdict['spdx'] ?? '(none)',
            ));
            if (! $force) {
                $this->line('  Pass --force to install anyway (the refusal reason is recorded in the audit log).');
                app(ExtensionRefusalReport::class)->record(
                    $licenseVerdict['reason'] ?? 'License is not accepted by this Dixlase install.'
                );

                return 1;
            }
            $this->warn('Proceeding despite license guard refusal because --force was passed.');
            $this->forcedPast['license'] = (string) ($licenseVerdict['reason'] ?? $licenseVerdict['status']);
        } elseif ($licenseVerdict['verdict'] === LicenseCompatibilityChecker::VERDICT_WARN) {
            $this->warn(sprintf(
                'License notice: %s',
                $licenseVerdict['reason'] ?? 'License is not in the accepted-licenses table.',
            ));
        }

        // composer.json require entries core will never install (#615).
        // A notice, not a refusal: the same finding lowers the health score.
        foreach (ComposerRequirePolicy::disallowedInDirectory($pluginPath) as $package) {
            $this->warn(sprintf(
                'Dependency notice: %s',
                __('services/plugin/plugin_health_scorer.composer_dependency_disallowed', ['package' => $package]),
            ));
        }

        // The manifest's requires.dixlase / requires.php (dixlase-core#473).
        // Not overridable: the plugin says it will not work on this site.
        $requirementRefusal = $this->unmetRequirementMessage(is_array($pluginData ?? null) ? $pluginData : [], $pluginName, 'installed');
        if ($requirementRefusal !== null) {
            $this->error($requirementRefusal);

            return 1;
        }

        // Health / signature gate (dixlase-core#492), checked before anything
        // is written or any of the plugin's code (migrations, seeders, npm)
        // runs. The admin panel refuses to install a Blocked plugin under a
        // preset that requires a scan, and refuses to enable one under any
        // preset but Development; --enable additionally needs --force for
        // the outcomes the admin panel asks the operator to confirm.
        $enable = (bool) $this->option('enable');
        if (($enable || ExtensionScanPolicy::isScanRequired())
            && ! $this->passesActivationGate('plugin', $slug, $pluginName, 'installed', $force, requireConfirmation: $enable)) {
            return 1;
        }

        // Link the plugin to the source it can be updated from. In
        // order: an explicit --source, the sidecar dls:plugin:download
        // --extract (or the admin add page) left next to plugin.json,
        // then the official-source default for an official-vendor
        // package. A third-party plugin with none of those is left
        // unlinked and dls:plugin:update refuses to run for it. The
        // sidecar is read here and removed once the row is written so a
        // failed install can still be retried with it.
        $sourceId = $this->option('source') !== null ? (int) $this->option('source') : null;
        $download = $sidecar->read($pluginPath);
        $linkage = app(ExtensionSourceManager::class)->resolveInstallLinkage(
            $slug,
            'plugin',
            $sourceId,
            $download,
            $packageName,
            $composerName,
        );

        // A download older than its source's latest release is still
        // installed (the operator may want exactly this version), but not
        // silently (dixlase-core#456).
        $freshness = app(ExtensionDownloadFreshness::class);
        $newer = $freshness->newerRelease('plugin', $pluginName, $slug, $version);
        if ($newer !== null) {
            $this->warn(__('admin/command/plugin-install.stale_download', [
                'latest' => $newer,
                'slug' => $slug,
                'version' => $version,
            ]));
        }

        // The newer release is already known, so the installed card shows
        // its update badge now rather than after the next update check
        // (#486). Left out when there is none, so a reinstall over an
        // existing row keeps what the last check recorded.
        $availableVersion = $freshness->availableVersionToRecord($newer, $download, $linkage);

        // Register in database. The query builder's updateOrInsert() writes
        // no timestamps, which left created_at NULL on every installed
        // plugin; the callable form sets created_at only when inserting.
        DB::table('plugins')->updateOrInsert(
            ['name' => $pluginName],
            fn (bool $exists) => ($exists ? [] : ['created_at' => now()]) + [
                'package_name' => $packageName,
                // What plugin.json declares, not what the directory name
                // suggests. Composing it from the directory recorded
                // Plugins\DixlaseSeo for a plugin whose files declare
                // Plugins\DixlaseSEO, and PluginServiceProvider builds
                // command class names from this column (#488).
                'namespace' => $namespace ?? "Plugins\\$pluginName",
                'directory' => $pluginName,
                'slug' => $slug,
                'description' => $description,
                'license' => $license,
                'author' => $author,
                'email' => $email,
                'url' => $web,
                'version' => $version, // Get from composer.json
                'source_id' => $linkage['source_id'] ?? null,
                'source_repo' => $linkage['source_repo'] ?? null,
                'installed_from_url' => $linkage['installed_from_url'] ?? null,
                'installation_method' => $linkage['installation_method'] ?? null,
                'installed_at' => now(),
                'updated_at' => now(),
            ] + ($availableVersion !== null ? ['available_version' => $availableVersion] : [])
        );

        $sidecar->delete($pluginPath);

        $this->info(__('admin/command/plugin-install.installed', [
            'pluginName' => $pluginName,
        ]));

        if ($linkage === null) {
            $this->warn("Plugin '{$pluginName}' is not linked to an extension source; dls:plugin:update will not work for it. Re-run with --source=<id> to link it.");
        }

        // Register the plugin's PSR-4 namespaces before anything below
        // needs its classes. The admin add page does this at download /
        // extract time, but the CLI chain (dls:plugin:download --extract,
        // a git clone, a hand-copied directory) reaches this command
        // with composer.local.json still describing the previous set of
        // plugins: the plugin's controllers would not resolve (routes
        // 500 with "Class ... does not exist") and the class_exists()
        // seeder check below would silently skip its DatabaseSeeder.
        // Same call ThemeInstall makes.
        // Installing is the point where the plugin's autoload.files may run.
        ComposerLocalManifest::clearPendingInstall($pluginPath);
        if (ComposerLocalHelper::syncAutoload()) {
            $this->info('Updated composer.local.json');
        } else {
            $this->warn('Failed to sync composer.local.json; run `'.ComposerLocalHelper::RECOVERY_COMMAND.'` if plugin pages error.');
        }

        // Run migrations
        $this->info(__('admin/command/plugin-install.migrating'));
        $migrator = new PluginMigrator(app(Filesystem::class), app(ConnectionResolverInterface::class), 'plugin_migrations', $slug);
        $migrator->migrate($pluginName);

        // Run seeder (only if DatabaseSeeder exists)
        $seederClass = "Plugins\\{$pluginName}\\Database\\Seeders\\DatabaseSeeder";
        if (class_exists($seederClass)) {
            $this->info(__('admin/command/plugin-install.seeding'));
            // The install row covers the seeder (#749)
            ExtensionAuditScope::run(fn () => $this->call('dls:plugin:seed', [
                'plugin' => $pluginName,
                '--force' => true,
            ]));
        }

        // Build front-end assets if the plugin ships its own npm pipeline.
        // No-op when the plugin has no package.json (most plugins) or when
        // assets are already compiled (re-install / unchanged sources).
        $this->buildExtensionAssets($pluginPath, $this->resolveAssetBuildMode());

        // Backfill any settings defaults the plugin declares via
        // ProvidesSettingsDefaultsInterface. On a fresh install this is
        // typically a no-op (the plugin's own DatabaseSeeder above already
        // filled the table) but the contract makes install / update
        // symmetric, and covers re-installs / --force where the seeder
        // was skipped or the table was hand-modified. Idempotent by design.
        $sync = app(\App\Services\Extension\ExtensionSettingsDefaultsSync::class)
            ->syncForExtension($pluginPath, 'plugin');
        if ($sync['synced_keys'] !== []) {
            $this->line(sprintf(
                'Settings defaults synced into %s: %d key(s).',
                $sync['table'],
                count($sync['synced_keys']),
            ));
        }

        // Discard any Blade views compiled against a prior version of this
        // plugin (relevant for re-install / --force re-install where the
        // .blade.php files were replaced). Update / rollback paths clear the
        // view cache too — this keeps install consistent with them.
        // Paired with view:cache in CompiledViewCacheRebuilder so the
        // next request does not write to storage/framework/views/
        // mid-navigation (Vite cancels the navigation in dev — see
        // the helper's class docblock).
        \App\Services\View\CompiledViewCacheRebuilder::rebuild();

        // Recorded before the optional enable below, which records itself.
        // The new code has not been scanned yet unless the gate did it, so
        // scan now for the health the row and the notice report.
        $plugin = Plugin::where('name', $pluginName)->first();
        $this->recordExtensionOperation(ExtensionOperationService::TYPE_PLUGIN, ExtensionOperationService::OPERATION_INSTALLED, $plugin, [
            'name' => $pluginName,
            'slug' => $slug,
            'version' => $version,
            'health_status' => $this->extensionHealthStatus(ExtensionOperationService::TYPE_PLUGIN, $slug, rescan: true),
        ]);

        // The first version-history row. Written here rather than in the
        // admin controller so a CLI install records it too.
        if ($plugin !== null) {
            ExtensionUpdateRecorder::installed($plugin, $this->appliedById());
        }

        // Confirm plugin activation (only if --enable option is not specified)
        // When running via web, interactive input is not possible, so judge only by presence of --enable option
        if ($enable) {
            return $this->call('dls:plugin:enable', [
                'pluginName' => $pluginName,
                '--force' => $force,
                '--applied-by' => $this->option('applied-by'),
            ]);
        } elseif (app()->runningInConsole() && ! app()->runningUnitTests()) {
            // Show confirmation prompt only when running from CLI
            if ($this->confirm(__('admin/command/plugin-install.enable_confirm', [
                'pluginName' => $pluginName,
            ]), false)) {
                return $this->call('dls:plugin:enable', [
                    'pluginName' => $pluginName,
                    '--force' => $force,
                    '--applied-by' => $this->option('applied-by'),
                ]);
            } else {
                $this->info(__('admin/command/plugin-install.enable_skipped', [
                    'pluginName' => $pluginName,
                ]));
            }
        } else {
            $this->info(__('admin/command/plugin-install.enable_skipped', [
                'pluginName' => $pluginName,
            ]));
        }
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
