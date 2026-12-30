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

namespace App\Helpers;

use App\Services\Extension\PluginAutoloadState;
use App\Support\ComposerLocalManifest;
use App\Support\Process\PhpBinary;
use App\Support\Process\SubprocessEnvironment;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class ComposerLocalHelper
{
    /**
     * The recovery one-liner to print when syncAutoload() fails.
     *
     * Its composer half must stay identical to what regenerateAutoload()
     * runs. `--optimize` is not a performance flag here: an extension whose
     * directory name differs in case from the namespace its files declare
     * resolves only through the optimized classmap, so advising a dump
     * without it breaks the very extension the advice was meant to rescue
     * (#488). The flag is load-bearing until the directory name is derived
     * from the manifest everywhere.
     */
    public const RECOVERY_COMMAND = 'php scripts/sync-local-autoload.php && composer dump-autoload --optimize --no-scripts';

    /**
     * Path to composer.local.json file
     */
    protected static function getComposerLocalPath(): string
    {
        return base_path('composer.local.json');
    }

    /**
     * Automatically generate composer.local.json from plugins/ and themes/ directories
     *
     * Before generating, the list of plugins whose `autoload.files` are
     * withheld is brought in line with the database (see
     * {@see PluginAutoloadState::reconcile()}), so every install, delete,
     * core update and restore leaves a disabled plugin's eager files out of
     * the map. Skipped quietly when the database cannot be read.
     *
     * @param  bool  $reconcile  Re-derive the disabled-plugin list from the database first.
     *                           Plugin enable passes false: it changes the list itself,
     *                           before the database says the plugin is enabled.
     * @param  bool  $requireDump  Report failure when `composer dump-autoload` fails.
     *                             By default a failed dump is only logged, because
     *                             the extension's files are already in place.
     * @return bool Whether it succeeded
     */
    public static function syncAutoload(bool $reconcile = true, bool $requireDump = false): bool
    {
        try {
            if ($reconcile) {
                // Best effort: without the database the list on disk is
                // used as it is, which is what the standalone script does.
                try {
                    app(PluginAutoloadState::class)->reconcile();
                } catch (\Throwable $e) {
                    Log::warning('Could not bring the plugin autoload state in line with the database', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $composerLocalPath = self::getComposerLocalPath();

            // Generation lives in ComposerLocalManifest, shared with
            // scripts/sync-local-autoload.php. Both write this same file, so
            // any difference between them is silently decided by whichever ran
            // last -- see the class docblock for what that cost us.
            $manifest = ComposerLocalManifest::build(base_path());

            file_put_contents($composerLocalPath, ComposerLocalManifest::encode($manifest));

            // Regenerate autoload to reflect composer.local.json
            // Continue with only a warning even if it fails, since plugin placement itself is already complete
            $dumped = self::regenerateAutoload();

            return $dumped || ! $requireDump;
        } catch (\Exception $e) {
            Log::error('Failed to sync composer.local.json: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Rebuild bootstrap/cache/packages.php after vendor/ has been swapped
     *
     * Laravel's package-discovery manifest lists the service providers of
     * every auto-discovered package in vendor/. Core update, core rollback
     * and a --refetch-vendor backup restore all replace vendor/ wholesale,
     * so a package the old tree had and the new one lacks stays listed —
     * for example a dev-only package on a baseline installed with dev
     * dependencies, swapped for a release's --no-dev vendor/. The next boot
     * then dies with `Class "...ServiceProvider" not found` and the whole
     * site returns 500.
     *
     * This must run in-process through Artisan::call(), never as a new
     * `php artisan` process. PackageManifest::build() only reads
     * vendor/composer/installed.json and never instantiates a provider, so
     * it succeeds here; a fresh process would boot the framework from the
     * stale manifest and die on the missing provider before the command ran.
     * bootstrap/cache/services.php needs no handling: ProviderRepository
     * recompiles it on the next boot once the provider list has changed.
     *
     * @return bool Whether it succeeded (failures are logged, not thrown)
     */
    public static function rebuildPackageManifest(): bool
    {
        try {
            $exitCode = Artisan::call('package:discover', ['--no-interaction' => true]);

            if ($exitCode !== 0) {
                Log::warning('package:discover failed after vendor swap', [
                    'exit_code' => $exitCode,
                    'output' => Artisan::output(),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Failed to rebuild the package manifest after vendor swap', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Execute composer dump-autoload to regenerate autoload classmap / psr-4
     *
     * Call immediately after adding/removing plugins/themes to reflect new PSR-4 mappings
     * to the Laravel runtime. In environments where the composer binary is not available,
     * continue with a warning log (do not treat as a fatal error)
     *
     * @return bool Whether composer finished successfully
     */
    protected static function regenerateAutoload(): bool
    {
        try {
            $command = self::composerCommand(['dump-autoload', '--optimize', '--no-scripts']);

            $process = new Process(
                $command,
                base_path(),
                self::composerEnvironment(),
                null,
                60
            );
            $process->run();

            if (! $process->isSuccessful()) {
                // Both composer and php-fpm report on stdout, so a failure
                // logged from stderr alone said nothing at all. Record the
                // command too: without it an exit code cannot be traced back
                // to the binary that produced it.
                Log::warning('composer dump-autoload failed after composer.local.json sync', [
                    'command' => implode(' ', $command),
                    'exit_code' => $process->getExitCode(),
                    'stdout' => mb_substr(trim($process->getOutput()), 0, 2000),
                    'stderr' => mb_substr(trim($process->getErrorOutput()), 0, 2000),
                ]);

                return false;
            }

            self::forgetCompiledAutoloader();

            return true;
        } catch (\Throwable $e) {
            Log::warning('Failed to regenerate autoload', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Drop OPcache's copies of the autoloader composer just rewrote.
     *
     * Composer ran in a child process, so this process's OPcache still holds
     * the previous map; until it revalidates, a request could boot a plugin
     * that was just enabled against a map without its `autoload.files`. The
     * cache is shared by every worker of the pool, so invalidating here is
     * enough. A no-op where OPcache is off (the CLI, usually).
     */
    protected static function forgetCompiledAutoloader(): void
    {
        if (! function_exists('opcache_invalidate')) {
            return;
        }

        foreach (glob(base_path('vendor/composer/autoload_*.php')) ?: [] as $file) {
            @opcache_invalidate($file, true);
        }
    }

    /**
     * Command line for a composer run.
     *
     * Composer is normally started through its `#!/usr/bin/env php` shebang,
     * which needs both composer and php on the child's PATH. When the
     * composer entry point can be located and a CLI interpreter resolved,
     * start it with that interpreter instead, so the run no longer depends
     * on how the web server's PATH is set up.
     *
     * The interpreter comes from PhpBinary, not from PHP_BINARY: under
     * PHP-FPM the latter is the FPM binary, which ignores the script it is
     * handed, prints its usage to stdout and exits 64. Every dump-autoload
     * core fired from a web request died that way — logged as a warning
     * with an empty stderr, and otherwise silent.
     *
     * @param  array<int, string>  $arguments
     * @return array<int, string>
     */
    protected static function composerCommand(array $arguments): array
    {
        $composer = self::locateComposer();

        if ($composer !== null) {
            $php = PhpBinary::cli();

            if ($php !== null) {
                return array_merge([$php, $composer], $arguments);
            }

            // No CLI interpreter: fall back to the shebang, which needs php
            // on the child's PATH (SubprocessEnvironment guarantees one).
            if (is_executable($composer)) {
                return array_merge([$composer], $arguments);
            }
        }

        return array_merge(['composer'], $arguments);
    }

    /**
     * Path to a composer entry point that is a PHP script, or null.
     */
    protected static function locateComposer(): ?string
    {
        foreach (self::composerCandidates(PhpBinary::cli()) as $candidate) {
            if (is_file($candidate) && is_readable($candidate) && self::isPhpScript($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Where composer may be, in order of preference.
     *
     * The directory of the interpreter comes last, and only when PATH has no
     * composer at all: a wrapper someone put on PATH is their choice and is
     * left to run through its shebang. Laravel Herd needs this step. It keeps
     * composer beside php, and neither its FPM nor a CLI process started from
     * a web request has that directory on PATH.
     *
     * @param  string|null  $php  The CLI interpreter that will run composer
     * @return array<int, string>
     */
    protected static function composerCandidates(?string $php): array
    {
        $candidates = [];

        // Set by Composer itself when core runs inside a composer script.
        $fromEnv = getenv('COMPOSER_BINARY') ?: ($_SERVER['COMPOSER_BINARY'] ?? '');
        if (is_string($fromEnv) && $fromEnv !== '') {
            $candidates[] = $fromEnv;
        }

        $candidates[] = base_path('composer.phar');

        $onPath = false;
        foreach (SubprocessEnvironment::pathDirectories() as $directory) {
            foreach (['composer', 'composer.phar'] as $name) {
                $candidates[] = $directory.'/'.$name;
                $onPath = $onPath || is_file($directory.'/'.$name);
            }
        }

        if (! $onPath && $php !== null) {
            $candidates[] = dirname($php).'/composer';
            $candidates[] = dirname($php).'/composer.phar';
        }

        return $candidates;
    }

    /**
     * Whether a file is a PHP script or phar this interpreter can run.
     *
     * Guards against a `composer` that is a shell wrapper (a docker or
     * asdf shim, for instance) — handing that to PHP_BINARY would fail.
     */
    protected static function isPhpScript(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }

        $head = (string) fread($handle, 256);
        fclose($handle);

        if (str_starts_with($head, '<?php')) {
            return true;
        }

        $firstLine = strtok($head, "\n");
        if (! is_string($firstLine) || ! str_starts_with($firstLine, '#!')) {
            return false;
        }

        return str_contains($firstLine, 'php');
    }

    /**
     * Environment for the composer subprocess.
     *
     * PATH is restored (see SubprocessEnvironment), and composer is given a
     * writable home when the process has none — under PHP-FPM, HOME is
     * often unset, and composer then tries to write its cache to / and
     * fails.
     *
     * @return array<string, string>
     */
    protected static function composerEnvironment(): array
    {
        $extra = [];

        $home = getenv('HOME') ?: ($_SERVER['HOME'] ?? '');
        // $_SERVER['HOME'] is the process environment, not request input, and the path is
        // only tested for writability (#1017).
        // nosemgrep: php.lang.security.injection.tainted-filename.tainted-filename
        if (! is_string($home) || $home === '' || ! is_writable($home)) {
            $composerHome = storage_path('app/private/composer-home');
            if (! is_dir($composerHome)) {
                @mkdir($composerHome, 0775, true);
            }
            if (is_dir($composerHome)) {
                $extra['COMPOSER_HOME'] = $composerHome;
            }
        }

        return SubprocessEnvironment::inherit($extra);
    }

    /**
     * Get the contents of composer.local.json
     */
    public static function getComposerLocalContent(): ?array
    {
        $composerLocalPath = self::getComposerLocalPath();

        if (! File::exists($composerLocalPath)) {
            return null;
        }

        $content = File::get($composerLocalPath);

        return json_decode($content, true);
    }

    /**
     * Check if composer.local.json exists
     */
    public static function exists(): bool
    {
        return File::exists(self::getComposerLocalPath());
    }

    /**
     * Check if a specific plugin is included in composer.local.json
     *
     * @param  string  $pluginName  Plugin name
     */
    public static function hasPlugin(string $pluginName): bool
    {
        $content = self::getComposerLocalContent();

        if ($content === null || ! isset($content['autoload']['psr-4'])) {
            return false;
        }

        $namespace = "Plugins\\{$pluginName}\\App\\";

        return isset($content['autoload']['psr-4'][$namespace]);
    }

    /**
     * Check if a specific theme is included in composer.local.json
     *
     * @param  string  $themeName  Theme name
     */
    public static function hasTheme(string $themeName): bool
    {
        $content = self::getComposerLocalContent();

        if ($content === null || ! isset($content['autoload']['psr-4'])) {
            return false;
        }

        $namespace = "Themes\\{$themeName}\\App\\";

        return isset($content['autoload']['psr-4'][$namespace]);
    }
}
