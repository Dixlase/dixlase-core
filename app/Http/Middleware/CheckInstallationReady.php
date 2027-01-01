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

namespace App\Http\Middleware;

use App\Support\Install\FinalizePendingMarker;
use App\Support\Install\FinalizeRedirectTarget;
use App\Support\Install\InstalledMarker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckInstallationReady
{
    /** Session flag: the "database not reachable yet" line was already logged. */
    private const DB_NOT_READY_LOGGED_KEY = 'install_db_not_ready_logged';

    /**
     * Paths excluded from installation check
     */
    protected array $excludedPaths = [
        'csp-report',              // CSP violation report endpoint
        '_boost/*',                // MCP/Windsurf development tools
        'install/verify-mail/*',   // mail-reception verification during install
        'system/fpm-cache-reset',  // Round 5 PR-N: FPM opcache/realpath reset invoked by dls:core:update - must remain reachable during core install/update/rollback windows
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check excluded paths (CSP reports, etc.)
        if ($this->isExcludedPath($request)) {
            return $next($request);
        }

        // Pre-check installation status (to minimize log output)
        $installed = $_SERVER['INSTALLED'] ?? $_ENV['INSTALLED'] ?? env('INSTALLED') ?? config('app.installed');
        $isInstalled = ($installed === 'true' || $installed === true);

        // Do not output logs after installation is complete

        // Switch session driver to file during installation
        if (! $isInstalled) {
            $this->ensureFileSessionDriver();
        }

        // Set language from session
        if (session()->has('install_locale')) {
            app()->setLocale(session('install_locale'));
        }

        // The environment file the framework loaded (base_path('.env') in
        // production; a test points it elsewhere).
        $envPath = app()->environmentFilePath();
        $envExamplePath = base_path('.env.example');

        // Creating .env and generating APP_KEY is the installer's job, for a
        // site that has never been installed. On a site that has been — by
        // its flag, or by a database that already holds a completed install
        // after .env was lost — a new key would make every session,
        // encrypted setting and signed URL unreadable and hide the original
        // problem behind a different one. A web request must not rewrite an
        // installed site's configuration, so it stops here instead.
        if ($this->environmentFileNeedsSetup($envPath)) {
            $probe = [];
            $marked = InstalledMarker::exists();
            $migrated = ! $isInstalled && $this->checkMigrationCompleted($probe);
            if ($isInstalled || $migrated || $marked) {
                if (empty(config('app.key'))) {
                    Log::critical('The site is installed but has no APP_KEY. Refusing to create .env or generate a key from a web request; restore the original .env (or APP_KEY).', [
                        'env_file_exists' => file_exists($envPath),
                        'installed_flag' => $isInstalled,
                        'installed_marker' => $marked,
                    ]);

                    abort(503, __('http/middleware/check_installation_ready.installed_site_without_app_key'));
                }

                // Known to be installed only from the marker: the flag and
                // the database are both out of reach (the usual case once
                // .env is lost on MySQL / MariaDB). Opening the wizard here
                // would install over the site, so stop instead.
                if (! $isInstalled && ! $migrated) {
                    Log::critical('The site is recorded as installed, but its .env is missing or incomplete and the database cannot be reached. Refusing to open the install wizard; restore the original .env.', [
                        'env_file_exists' => file_exists($envPath),
                        'installed_marker' => InstalledMarker::path(),
                    ]);

                    abort(503, __('http/middleware/check_installation_ready.installed_site_without_env'));
                }

                // The key reaches the application from the process
                // environment; leave the file alone.
            } else {
                $redirect = $this->prepareEnvironmentFile($request, $envPath, $envExamplePath);
                if ($redirect !== null) {
                    return $redirect;
                }
            }
        }

        // Check installation status (prioritize .env settings)
        // Already checked above, so reuse
        $currentRoute = $request->route() ? $request->route()->getName() : 'unknown';

        // Check migration completion (log output only when not installed)
        $debugInfo = [];
        $isMigrated = $this->checkMigrationCompleted($debugInfo, ! $isInstalled);

        if ($this->shouldSelfHealInstalledFlag($request, $isInstalled, $isMigrated)) {
            $this->selfHealInstalledFlag($envPath);
            $isInstalled = true;
        }

        // Sites installed before the marker existed get one here.
        if ($isInstalled && ! InstalledMarker::exists()) {
            InstalledMarker::mark();
        }

        // Do not output logs after installation is complete

        if (! $isInstalled) {
            // Handle uninstalled state

            if ($request->is('install') || $request->is('install/*')) {
                // Access within install routes

                if ($request->is('install/complete')) {
                    // Access to completion screen
                    if (! $isMigrated) {
                        // Accessing completion screen when migration incomplete → redirect to initial screen
                        return redirect()->route('install.index');
                    }
                    // Allow completion screen display if migration is complete
                    if ($request->hasSession()) {
                        session(['install_process_completed' => true]);
                    }
                    // It's the completion screen itself, so let it pass through
                } elseif ($request->is('install/finalize') || $currentRoute === 'install.finalize') {
                    // Finalize writes INSTALLED=true. It is only meaningful
                    // after the migrations ran and the completion screen was
                    // shown (which sets the finalize-pending marker). Letting
                    // it through unconditionally allowed any visitor to mark
                    // an empty database as installed, which left every page
                    // failing and closed /install behind it.
                    if (! $isMigrated || ! FinalizePendingMarker::isPending()) {
                        return redirect()->route('install.index');
                    }
                } else {
                    // Other installation flow (index, environment, settings, database, confirm)
                    if ($isMigrated) {
                        // Migration complete → redirect to completion screen
                        session(['install_process_completed' => true]);

                        return redirect()->route('install.complete');
                    }
                    // Allow installation flow to continue if migration is incomplete
                }
            } else {
                // Access to routes other than install (front page, etc.)

                if ($isMigrated) {
                    // Migration complete → to completion screen
                    // Only if not already redirecting to completion screen
                    // Check only when session is available
                    if ($request->hasSession() && ! $request->session()->has('_redirect_to_complete')) {
                        session(['install_process_completed' => true]);
                        $request->session()->put('_redirect_to_complete', true);

                        return redirect()->route('install.complete');
                    } elseif ($request->hasSession()) {
                        // Prevent redirect loop: pass through if already redirected
                    } else {
                        // Redirect if session is not available
                        return redirect()->route('install.complete');
                    }
                } else {
                    // Migration incomplete → to installation start screen
                    return redirect()->route('install.index');
                }
            }
        } else {
            // Prevent access to installation screen when already installed
            if ($request->is('install') || $request->is('install/*')) {
                return redirect($this->alreadyInstalledRedirectTarget($request))
                    ->with('message', __('http/middleware/check_installation_ready.app_already_installed'));
            }
        }

        return $next($request);
    }

    /**
     * Whether the environment file is missing or carries no APP_KEY.
     */
    private function environmentFileNeedsSetup(string $envPath): bool
    {
        if (! file_exists($envPath)) {
            return true;
        }

        $envContent = @file_get_contents($envPath);
        if ($envContent === false) {
            // Unreadable: let prepareEnvironmentFile() report it.
            return true;
        }

        return ! preg_match('/^APP_KEY=(.+)$/m', $envContent, $matches) || trim($matches[1]) === '';
    }

    /**
     * Create .env from .env.example and generate APP_KEY, for a site that
     * has not been installed yet.
     *
     * Returns a redirect when a key was generated, so the next request runs
     * with it.
     */
    private function prepareEnvironmentFile(Request $request, string $envPath, string $envExamplePath): ?Response
    {
        try {
            // If .env file does not exist, copy from .env.example to generate it
            $freshlyCreated = false;
            if (! file_exists($envPath)) {
                if (file_exists($envExamplePath)) {
                    $copied = copy($envExamplePath, $envPath);
                    if ($copied) {
                        chmod($envPath, 0664);
                        $freshlyCreated = true;
                        Log::channel('install')->info('.env file was created from .env.example');
                    } else {
                        Log::error('Failed to copy .env.example to .env');
                        throw new \RuntimeException('Failed to create .env file');
                    }
                } else {
                    Log::error('.env.example file not found');
                    throw new \RuntimeException('.env.example file not found. Please create one.');
                }
            }

            // On first creation, overwrite the placeholder APP_URL with a value
            // derived from the current request so the installer's asset() / route()
            // helpers emit URLs that match the scheme the browser is using.
            // Without this, a site served via HTTPS behind a reverse proxy ends up
            // with APP_URL=http://localhost from .env.example, which breaks CSP
            // and causes mixed-content warnings on the install screens.
            if ($freshlyCreated) {
                $this->seedAppUrl($request, $envPath);
            }

            // Get .env file contents
            $envContent = file_get_contents($envPath);
            if ($envContent === false) {
                Log::error('Failed to read .env file');
                throw new \RuntimeException('Failed to read .env file');
            }

            // Check if APP_KEY is set
            if (! preg_match('/^APP_KEY=(.+)$/m', $envContent, $matches) || empty(trim($matches[1] ?? ''))) {
                // Generate new APP_KEY
                $newKey = 'base64:'.base64_encode(random_bytes(32));

                // Update .env file
                $updatedContent = preg_replace(
                    '/^APP_KEY=.*$/m',
                    'APP_KEY='.$newKey,
                    $envContent,
                    -1,
                    $count
                );

                // Append if no match found
                if ($count === 0) {
                    $updatedContent .= "\nAPP_KEY=".$newKey."\n";
                }

                // Write to file
                $written = file_put_contents($envPath, $updatedContent, LOCK_EX);
                if ($written === false) {
                    Log::error('Failed to write to .env file');
                    throw new \RuntimeException('Failed to update APP_KEY in .env file');
                }

                Log::channel('install')->info('APP_KEY was generated and saved to .env');

                // Reflect settings to runtime
                config(['app.key' => $newKey]);
                if (function_exists('opcache_invalidate')) {
                    opcache_invalidate($envPath, true);
                }

                // Reload .env and redirect (to ensure encryption key is applied)
                return redirect($request->fullUrl());
            }
        } catch (\Exception $e) {
            Log::error('Environment setup error: '.$e->getMessage());
            throw $e;
        }

        return null;
    }

    /**
     * Where to send an /install request that arrives after installation.
     *
     * A double click on the completion screen sends finalize twice, and the
     * browser follows only the response to the second request. The first one
     * has already written INSTALLED=true, so without this the second lands on
     * the front page instead of the destination the operator chose. A repeated
     * finalize therefore follows its own `redirect_to` — the value comes from
     * the client, so nothing is disclosed — as long as it stays on this host
     * (FinalizeRedirectTarget). Everything else goes to the front page.
     */
    private function alreadyInstalledRedirectTarget(Request $request): string
    {
        if (! $request->isMethod('POST') || ! $request->is('install/finalize')) {
            return '/';
        }

        return FinalizeRedirectTarget::for($request);
    }

    /**
     * Decide whether this request may restore a lost INSTALLED flag.
     *
     * The self-heal exists for one situation: the database clearly shows
     * a completed install (migrations populated, core tables present, an
     * admin user, site_settings.site_name set) while `.env` says
     * otherwise — almost always because `.env` was deleted, swapped with
     * `.env.example` for a CI reproduction, or edited by a misbehaving
     * deploy script. There the flag is the unreliable signal, not the
     * database, and restoring it keeps admins from being bounced to
     * /install/complete on every fresh session.
     *
     * The install wizard produces the same mismatch legitimately: between
     * confirm() (the DB has just been migrated) and finalize() (the
     * operator presses a button on the completion screen) INSTALLED is
     * false on purpose. Healing inside that window flips the flag early,
     * and the "already installed" branch in handle() then redirects the
     * pending finalize POST to the front page — so the completion
     * screen's buttons appear to do nothing, and finalize()'s work
     * (session driver restore, install-time audit log chaining) is
     * skipped entirely.
     *
     * Excluding install routes is not enough by itself: the completion
     * screen is a page, and the assets and favicon the browser pulls
     * alongside it are ordinary requests that satisfy every other part of
     * the condition. FinalizePendingMarker marks the window instead, so a
     * request of any kind can recognise it.
     */
    private function shouldSelfHealInstalledFlag(Request $request, bool $isInstalled, bool $isMigrated): bool
    {
        if ($isInstalled || ! $isMigrated) {
            return false;
        }

        if ($request->is('install') || $request->is('install/*')) {
            return false;
        }

        return ! FinalizePendingMarker::isPending();
    }

    /**
     * Persist INSTALLED=true to .env and propagate to the current PHP
     * process. Called when the database confirms a completed install
     * (see checkMigrationCompleted()) but the env flag disagrees — a
     * state that in practice always means .env was lost or overwritten
     * externally, never that the application became uninstalled.
     *
     * The .env write is idempotent: an existing `INSTALLED=` line is
     * rewritten in place; a missing one is appended. Failure to write
     * .env is non-fatal — putenv() / $_ENV / $_SERVER are still updated
     * so the current request can finish, and the next request will
     * retry the persist.
     */
    private function selfHealInstalledFlag(string $envPath): void
    {
        if (file_exists($envPath)) {
            $content = @file_get_contents($envPath);
            if (is_string($content)) {
                $count = 0;
                $updated = preg_replace('/^INSTALLED=.*$/m', 'INSTALLED=true', $content, -1, $count);
                if ($count === 0) {
                    $updated = rtrim($content, "\n")."\nINSTALLED=true\n";
                }
                @file_put_contents($envPath, $updated, LOCK_EX);
            }
        }

        putenv('INSTALLED=true');
        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        Log::channel('install')->warning(
            'CheckInstallationReady: database shows an installed application '
            .'but the INSTALLED env flag was false. .env has been auto-restored '
            .'to INSTALLED=true. Investigate why the flag was lost — usual '
            .'causes are an externally-deleted .env or one overwritten from '
            .'.env.example (e.g. CI-reproduction scripts).'
        );
    }

    /**
     * Overwrite the placeholder APP_URL in a freshly-created .env so the
     * installer issues correct asset / route URLs from the very first request.
     *
     * SECURITY: the host comes from $request->getHttpHost() (the Host header,
     * which is attacker-controllable and cannot be authenticated on a fresh
     * install — no allow-list exists yet). We reject syntactically invalid
     * hosts to block newline/control-char injection into .env, and the scheme
     * is trusted only via TRUSTED_PROXIES (see detectRequestScheme). A spoofed
     * first-request Host would otherwise poison password-reset / verification
     * links, so this value is only a prefill: the wizard's environment step
     * shows it as an editable field (InstallEnvironmentController), the
     * confirmation step shows it again, and the value confirmed there is what
     * InstallRunner writes to APP_URL.
     */
    private function seedAppUrl(Request $request, string $envPath): void
    {
        $scheme = $this->detectRequestScheme($request);
        $host = $request->getHttpHost();
        if ($host === '' || ! $this->isValidHost($host)) {
            Log::channel('install')->warning('APP_URL seeding skipped: missing or invalid Host header', [
                'host' => $host,
            ]);

            return;
        }

        $appUrl = $scheme.'://'.$host;

        $envContent = file_get_contents($envPath);
        if ($envContent === false) {
            return;
        }

        $updatedContent = preg_replace(
            '/^APP_URL=.*$/m',
            'APP_URL='.$appUrl,
            $envContent,
            -1,
            $count
        );

        if ($count === 0) {
            $updatedContent .= "\nAPP_URL=".$appUrl."\n";
        }

        $written = file_put_contents($envPath, $updatedContent, LOCK_EX);
        if ($written !== false) {
            config(['app.url' => $appUrl]);
            if (function_exists('opcache_invalidate')) {
                opcache_invalidate($envPath, true);
            }
            Log::channel('install')->info('APP_URL was seeded from current request', [
                'app_url' => $appUrl,
            ]);
        } else {
            Log::warning('Failed to seed APP_URL in .env');
        }
    }

    /**
     * Detect the public scheme of the current request.
     *
     * The scheme is trusted only via $request->isSecure(), which honours
     * X-Forwarded-Proto exclusively through TRUSTED_PROXIES. Raw X-Forwarded-Proto
     * and CF-Visitor headers are deliberately NOT read here: during install the
     * trusted-proxy list is usually still empty, so believing those headers would
     * let any client forge "https" and poison the seeded APP_URL.
     */
    private function detectRequestScheme(Request $request): string
    {
        if ($request->isSecure()) {
            return 'https';
        }

        return $request->getScheme() ?: 'http';
    }

    /**
     * Whether a Host header value is a syntactically valid host[:port].
     *
     * Defence-in-depth against control-character / newline injection into the
     * seeded APP_URL. It does NOT authenticate the host — on a fresh install no
     * allow-list exists yet, so the operator must still verify APP_URL after
     * installation.
     */
    private function isValidHost(string $host): bool
    {
        // hostname / IPv4, optional :port
        if (preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', $host) === 1) {
            return true;
        }

        // bracketed IPv6, optional :port
        return preg_match('/^\[[0-9A-Fa-f:]+\](:\d{1,5})?$/', $host) === 1;
    }

    /**
     * Check if migration is complete
     *
     * Integrated version of proposal 1 (migrations table) + proposal 3 (administrator check)
     *
     * @param  array  $debugInfo  Array to store debug information (passed by reference)
     * @param  bool  $logToInstall  Whether to output to installation log (default: false)
     */
    private function checkMigrationCompleted(array &$debugInfo = [], bool $logToInstall = false): bool
    {
        try {
            // Step 1: Check database connection
            $dbName = DB::connection()->getDatabaseName();
            $debugInfo['step1_db_connection'] = $dbName ? "OK ({$dbName})" : 'NG';

            if (! $dbName) {
                if ($logToInstall) {
                    Log::channel('install')->info(__('http/middleware/check_installation_ready.check_install_no_db_connection'));
                }

                return false;
            }

            // Step 2: Check if migrations table exists (Laravel standard)
            // Note: migrations table may not exist if installed via direct SQL execution
            //    If it doesn't exist, skip and proceed to next check
            // Consider table prefix: dls_migrations or migrations
            $hasMigrationsTable = DB::getSchemaBuilder()->hasTable('migrations');
            // The database answered: a later connection failure is news again.
            session()->forget(self::DB_NOT_READY_LOGGED_KEY);
            $debugInfo['step2_migrations_table'] = $hasMigrationsTable ? 'OK' : __('http/middleware/check_installation_ready.skip_direct_sql_execution');

            if ($hasMigrationsTable) {
                // Step 3: Check number of migration execution records
                try {
                    $migrationCount = DB::table('migrations')->count();
                    $minRequiredMigrations = 15;
                    $debugInfo['step3_migration_count'] = __('http/middleware/check_installation_ready.migration_count_required', ['migrationCount' => $migrationCount, 'minRequiredMigrations' => $minRequiredMigrations]);

                    if ($migrationCount < $minRequiredMigrations) {
                        return false;
                    }
                } catch (\Exception $e) {
                    // Skip if error occurs due to table name issues, etc.
                    $debugInfo['step3_migration_count'] = 'ERROR: '.$e->getMessage();
                }
            } else {
                $debugInfo['step3_migration_count'] = __('http/middleware/check_installation_ready.skip_migrations_table_not_found');
            }

            // Step 4: Check existence of main tables (just in case)
            $requiredTables = ['members', 'site_settings', 'themes'];
            $tableStatus = [];

            foreach ($requiredTables as $table) {
                $exists = DB::getSchemaBuilder()->hasTable($table);
                $tableStatus[$table] = $exists ? 'OK' : 'NG';

                if (! $exists) {
                    if ($logToInstall) {
                        Log::channel('install')->debug("CheckInstallationReady: main table '{$table}' does not exist");
                    }
                    $debugInfo['step4_tables'] = $tableStatus;

                    return false;
                }
            }
            $debugInfo['step4_tables'] = $tableStatus;

            // Step 5: Check if administrator user exists (evidence of initial data seeding)
            // role=10: SUPER_ADMIN, role=9: ADMIN
            $adminCount = DB::table('members')
                ->whereIn('role', [9, 10])
                ->count();
            $debugInfo['step5_admin_users'] = __('http/middleware/check_installation_ready.admin_count', ['adminCount' => $adminCount]);

            if ($adminCount === 0) {
                if ($logToInstall) {
                    Log::channel('install')->info(__('http/middleware/check_installation_ready.check_install_no_admin_user'));
                }

                return false;
            }

            if ($logToInstall) {
                Log::channel('install')->info(__('http/middleware/check_installation_ready.check_install_admin_user_check'));
            }

            // Step 6: Check if basic data exists in site_settings for
            // primary site (id=1) (additional confirmation). For multi-site support,
            // query while filtering by site_id
            $hasSiteName = DB::table('site_settings')
                ->where('site_id', 1)
                ->where('name', 'site_name')
                ->exists();
            $debugInfo['step6_site_name'] = $hasSiteName ? 'OK' : 'NG';

            if (! $hasSiteName) {
                if ($logToInstall) {
                    Log::channel('install')->info(__('http/middleware/check_installation_ready.check_install_no_site_settings_data'));
                }

                return false;
            }

            $debugInfo['result'] = '✅ ALL PASSED';
            if ($logToInstall) {
                Log::channel('install')->info(__('http/middleware/check_installation_ready.check_install_migration_completed'));
            }

            return true;
        } catch (\Exception $e) {
            $debugInfo['error'] = $e->getMessage();
            if ($logToInstall) {
                if ($this->isConnectionFailure($e)) {
                    // Until the wizard's database step, .env still holds the
                    // example connection (host "mysql" for Docker), so every
                    // wizard page failed to connect and logged it -- which
                    // reads like an error to anyone opening install.log.
                    // Record it once per session, worded as what it is.
                    if (! session()->has(self::DB_NOT_READY_LOGGED_KEY)) {
                        session()->put(self::DB_NOT_READY_LOGGED_KEY, true);
                        Log::channel('install')->info(__('http/middleware/check_installation_ready.check_install_database_not_ready').$e->getMessage());
                    }
                } else {
                    Log::channel('install')->info(__('http/middleware/check_installation_ready.check_install_migration_check_error').$e->getMessage());
                }
            }

            return false;
        }
    }

    /**
     * Whether the exception means "the database cannot be reached / does not
     * exist yet" rather than a problem with a reachable database.
     */
    private function isConnectionFailure(\Throwable $e): bool
    {
        if ($e instanceof \Illuminate\Database\SQLiteDatabaseDoesNotExistException) {
            return true;
        }

        $message = $e->getMessage();

        foreach (['[2002]', '[2005]', '[2006]', 'getaddrinfo', 'Connection refused', 'could not translate host name', 'could not connect to server'] as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Switch session driver to file during installation
     * Using guard-aware-database driver when DB tables don't exist yet will cause an error
     */
    private function ensureFileSessionDriver(): void
    {
        $currentDriver = config('session.driver');

        // Do nothing if already using file driver
        if ($currentDriver === 'file') {
            return;
        }

        // Switch to file if using database driver
        if (in_array($currentDriver, ['database', 'guard-aware-database'])) {
            config(['session.driver' => 'file']);

            // Rebind session manager
            app()->forgetInstance('session');
            app()->forgetInstance('session.store');

            Log::channel('install')->info(__('http/middleware/check_installation_ready.check_install_session_driver_switched'), [
                'original_driver' => $currentDriver,
            ]);
        }
    }

    /**
     * Check if path is excluded
     */
    protected function isExcludedPath(Request $request): bool
    {
        $path = $request->path();

        foreach ($this->excludedPaths as $pattern) {
            // Check wildcard pattern
            if (str_contains($pattern, '*')) {
                $regex = str_replace(['*', '/'], ['.*', '\/'], $pattern);
                if (preg_match("/^{$regex}$/", $path)) {
                    return true;
                }
            } elseif ($path === $pattern) {
                return true;
            }
        }

        return false;
    }
}
