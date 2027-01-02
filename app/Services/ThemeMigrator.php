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

namespace App\Services;

use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Migrations\MigrationRepositoryInterface;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @internal For Core use only. Do not reference from plugins/themes
 */
class ThemeMigrator
{
    protected Migrator $migrator;

    protected Filesystem $files;

    protected MigrationRepositoryInterface $repository;

    protected ?string $themeSlug;

    protected string $migrationTable;

    protected ConnectionResolverInterface $resolver;

    /**
     * Constructor
     */
    public function __construct(
        Filesystem $files,
        ConnectionResolverInterface $resolver,
        string $migrationTable = 'theme_migrations',
        ?string $themeSlug = null // nullable
    ) {
        $this->files = $files;
        $this->themeSlug = $themeSlug;
        $this->migrationTable = $migrationTable;
        $this->resolver = $resolver;

        // Create repository for `theme_migrations` table
        $this->repository = new ThemeMigrationRepository($resolver, $migrationTable, $themeSlug);

        // Create Migrator instance
        $this->migrator = new Migrator(
            $this->repository,
            $resolver,
            $this->files
        );

        // Set default database connection (change as needed)
        $this->migrator->setConnection($resolver->getDefaultConnection());
    }

    /**
     * Send the migrator's own output somewhere.
     *
     * A pretend run's SQL is written by the migrator, not returned, so a
     * caller that wants to show it has to hand over an output first.
     */
    public function setOutput(OutputInterface $output): void
    {
        $this->migrator->setOutput($output);
    }

    /**
     * The theme's migrations that have not run yet, in file order.
     *
     * @return list<string>
     */
    public function pendingMigrations(string $theme, ?string $path = null): array
    {
        $migrationPath = $path ?? base_path("themes/{$theme}/database/migrations");

        if (! $this->files->isDirectory($migrationPath)) {
            return [];
        }

        $files = array_keys($this->migrator->getMigrationFiles($migrationPath));

        return array_values(array_diff($files, $this->repository->getRan()));
    }

    /**
     * Run migrations for the specified theme
     *
     * @param  string  $theme  Theme name
     * @param  string|null  $path  Path to migration files (defaults to within theme directory)
     * @param  array  $options  Options (e.g. --force)
     * @return array Details of executed migrations, or -- for a pretend
     *               run, which writes nothing -- the migrations that would
     *               have run
     *
     * @throws \Exception
     */
    public function migrate(string $theme, ?string $path = null, array $options = []): array
    {
        $migrationPath = $path ?? base_path("themes/{$theme}/database/migrations");

        Log::info('ThemeMigrator: Starting migration', [
            'theme' => $theme,
            'path' => $migrationPath,
            'slug' => $this->themeSlug,
        ]);

        if (! $this->files->isDirectory($migrationPath)) {
            Log::error('ThemeMigrator: Migration path does not exist', ['path' => $migrationPath]);
            throw new \Exception("Migration path does not exist: {$migrationPath}");
        }

        // Get list of migration files
        $files = $this->files->glob($migrationPath.'/*.php');
        Log::info('ThemeMigrator: Found migration files', [
            'count' => count($files),
            'files' => array_map('basename', $files),
        ]);

        // Realign the ledger to the (possibly re-sorted) migration files
        // before computing what is pending: a release that renumbered a
        // migration must not have its CREATE re-run over the existing
        // table. No-op when the names already match.
        \App\Services\Migration\MigrationLedgerReconciler::reconcile(
            $this->resolver->connection($this->resolver->getDefaultConnection()),
            $this->migrationTable,
            'theme',
            $this->themeSlug,
            $migrationPath,
        );

        // What would run, computed before the run because a pretend run
        // writes nothing to the ledger and the before/after difference
        // below is then always empty -- which is what made --pretend
        // report "nothing to run" while migrations were pending (#694).
        $pretend = (bool) ($options['pretend'] ?? false);
        $pending = $pretend ? $this->pendingMigrations($theme, $migrationPath) : [];

        // Get migration files before execution
        $before = $this->repository->getRan();
        Log::info('ThemeMigrator: Migrations before run', ['count' => count($before)]);

        // Set migration path on migrator
        $this->migrator->run($migrationPath, [
            'pretend' => $options['pretend'] ?? false,
            'step' => $options['step'] ?? false,
        ]);

        if ($pretend) {
            Log::info('ThemeMigrator: Pretend run', [
                'theme' => $theme,
                'pending_count' => count($pending),
            ]);

            return $pending;
        }

        // Get migration files after execution
        $after = $this->repository->getRan($this->themeSlug);
        Log::info('ThemeMigrator: Migrations after run', ['count' => count($after)]);

        // Extract newly executed migration files
        $migrated = array_diff($after, $before);
        Log::info('ThemeMigrator: Migration completed', [
            'migrated_count' => count($migrated),
            'migrated' => array_values($migrated),
        ]);

        return array_values($migrated);
    }

    /**
     * Roll back migrations for the specified theme
     *
     * @param  string  $theme  Theme name
     * @param  array  $options  Options (e.g. --step=1)
     * @return array Notes for rolled back migrations
     *
     * @throws \Exception
     */
    public function rollback(string $theme, array $options = []): array
    {
        $migrationPath = base_path("themes/{$theme}/database/migrations");

        Log::info('ThemeMigrator: Starting rollback', [
            'theme' => $theme,
            'path' => $migrationPath,
            'slug' => $this->themeSlug,
            'options' => $options,
        ]);

        if (! $this->files->isDirectory($migrationPath)) {
            Log::error('ThemeMigrator: Migration path does not exist', ['path' => $migrationPath]);
            throw new \Exception("Migration path does not exist: {$migrationPath}");
        }

        // Get list of migration files
        $files = $this->files->glob($migrationPath.'/*.php');
        Log::info('ThemeMigrator: Found migration files for rollback', [
            'count' => count($files),
            'files' => array_map('basename', $files),
        ]);

        // Get migration files before rollback
        $before = $this->repository->getRan();
        Log::info('ThemeMigrator: Migrations before rollback', [
            'count' => count($before),
            'migrations' => $before,
        ]);

        // Set migration path on migrator
        $this->migrator->rollback($migrationPath, [
            'step' => $options['step'] ?? 1,
            'pretend' => $options['pretend'] ?? false,
        ]);

        // Get migration files after rollback
        $after = $this->repository->getRan();
        Log::info('ThemeMigrator: Migrations after rollback', [
            'count' => count($after),
            'migrations' => $after,
        ]);

        // Extract rolled back migration files
        $rolledBack = array_diff($before, $after);
        Log::info('ThemeMigrator: Rollback completed', [
            'rolled_back_count' => count($rolledBack),
            'rolled_back' => array_values($rolledBack),
        ]);

        return array_values($rolledBack);
    }

    /**
     * Whether the theme has a migrations directory to roll back.
     *
     * rollback() throws when it has none, which is not a failure for a
     * theme that never created a table.
     */
    public function hasMigrations(string $theme): bool
    {
        return $this->files->isDirectory(base_path("themes/{$theme}/database/migrations"));
    }

    /**
     * Refresh migrations for the specified theme
     *
     * @param  string  $theme  Theme name
     * @param  array  $options  Options (e.g. --step=1)
     * @return array Notes of migrations executed after refresh
     *
     * @throws \Exception
     */
    public function refresh(string $theme, array $options = []): array
    {
        // Rollback
        $rolledBack = $this->rollback($theme, $options);

        // Re-execute
        $migrated = $this->migrate($theme, null, $options);

        return array_merge($rolledBack, $migrated);
    }

    /**
     * Get migration status for the specified theme
     *
     * @param  string  $theme  Theme name
     *
     * @throws \Exception
     */
    public function getMigrationStatus(string $theme): array
    {
        $migrationPath = base_path("themes/{$theme}/database/migrations");

        if (! $this->files->isDirectory($migrationPath)) {
            throw new \Exception("Migration path does not exist: {$migrationPath}");
        }

        $migrations = $this->migrator->getMigrationFiles($migrationPath);

        $ran = $this->repository->getRan();
        $ran = array_filter($ran, function ($migration) use ($theme) {
            // Filter only migrations that include the theme name as prefix
            return Str::startsWith($migration, Str::snake($theme).'_');
        });

        $status = [];
        foreach ($migrations as $file => $path) {
            $status[] = [
                'migration' => basename($file, '.php'),
                'ran' => in_array(basename($file, '.php'), $ran),
            ];
        }

        return $status;
    }
}
