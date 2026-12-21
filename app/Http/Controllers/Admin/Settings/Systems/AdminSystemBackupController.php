<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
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

namespace App\Http\Controllers\Admin\Settings\Systems;

use App\Contracts\Backup\BackupServiceInterface;
use App\Contracts\Backup\RestoreServiceInterface;
use App\Helpers\AdminHelper;
use App\Helpers\AdminModeHelper;
use App\Http\Controllers\Admin\AdminLoggedInController;
use App\Http\Requests\Admin\Settings\Systems\AdminSystemBackupCreateRequest;
use App\Http\Requests\Admin\Settings\Systems\AdminSystemBackupSettingsRequest;
use App\Models\BackupRecord;
use App\Models\RestoreRecord;
use App\Models\SiteSetting;
use App\Services\Backup\AdminBackupRun;
use App\Services\Backup\BackupArchiveSigner;
use App\Services\Backup\BackupSchedule;
use App\Services\Backup\BackupVersionCheck;
use App\Services\Backup\CoreRestoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\PhpExecutableFinder;

/**
 * Backup management controller
 */
class AdminSystemBackupController extends AdminLoggedInController
{
    /**
     * Settings key: default backup targets (JSON array)
     */
    private const SETTING_DEFAULT_TARGETS = 'backup.default_targets';

    /**
     * Settings key: default retention days
     */
    private const SETTING_DEFAULT_RETENTION_DAYS = 'backup.default_retention_days';

    /**
     * Settings keys: source-tree exclusion flags ('1'/'0', default excluded)
     */
    private const SETTING_EXCLUDE_NODE_MODULES = 'backup.exclude_node_modules';

    private const SETTING_EXCLUDE_VENDOR = 'backup.exclude_vendor';

    public function __construct(
        protected BackupServiceInterface $backupService,
        protected RestoreServiceInterface $restoreService,
    ) {
        parent::__construct();
    }

    /**
     * Allowed "per page" options for the backup list (first is the default).
     */
    private const PER_PAGE_OPTIONS = [25, 50, 100, 200];

    /** How often the list reloads while a backup is being created */
    private const RUN_REFRESH_SECONDS = 5;

    /**
     * Backup list/creation screen
     */
    public function index(Request $request, AdminBackupRun $run)
    {
        $perPage = (int) $request->input('per_page', self::PER_PAGE_OPTIONS[0]);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_OPTIONS[0];
        }

        $records = BackupRecord::query()
            ->whereNotIn('status', [BackupRecord::STATUS_DELETED])
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        $this->viewParams['records'] = $records;
        $this->viewParams['signatureStatuses'] = $this->signatureStatuses($records->getCollection()->all());
        $this->viewParams['versionMismatches'] = $this->versionMismatches($records->getCollection()->all());
        $this->viewParams['perPageOptions'] = self::PER_PAGE_OPTIONS;
        $this->viewParams['currentPerPage'] = $perPage;
        $this->viewParams['availableTargets'] = $this->backupService->getAvailableTargets();
        $this->viewParams['defaultTargets'] = $this->resolveDefaultTargets();
        $this->viewParams['defaultRetentionDays'] = $this->resolveDefaultRetentionDays();
        $this->viewParams['modeData'] = AdminModeHelper::getViewModeData('settings.systems.backup');

        $running = $run->running();
        $this->viewParams['backupRun'] = $running;
        if ($running === null && ($finished = $run->pullResult()) !== null) {
            $this->flashRunResult($finished);
        }

        $response = response()->view('admin::settings.systems.backup.index', $this->viewParams);

        // The list reloads itself until the detached backup is done.
        return $running === null ? $response : $response->header('Refresh', (string) self::RUN_REFRESH_SECONDS);
    }

    /**
     * Backup detail screen (metadata + editable note)
     */
    public function show(BackupRecord $backup)
    {
        $this->viewParams['record'] = $backup;
        $this->viewParams['signatureStatus'] = app(BackupArchiveSigner::class)->check($backup);
        $this->viewParams['coreVersion'] = app(BackupVersionCheck::class)->versionOf($backup);
        $this->viewParams['fileExists'] = $backup->file_path && file_exists($backup->file_path);
        $this->viewParams['modeData'] = AdminModeHelper::getViewModeData('settings.systems.backup');

        return view('admin::settings.systems.backup.show', $this->viewParams);
    }

    /**
     * Update the free-form note on a backup record
     */
    public function updateNote(Request $request, BackupRecord $backup): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $backup->update(['note' => $validated['note'] ?? null]);

        return redirect()
            ->route('admin.settings.systems.backup.show', $backup)
            ->with('success', __('admin/settings/systems/backup/index.flash.note_updated'));
    }

    /**
     * Restore history screen
     */
    public function restores()
    {
        $records = RestoreRecord::query()
            ->with(['backupRecord', 'preRestoreBackup', 'restoredBy'])
            ->orderByDesc('restored_at')
            ->get();

        $this->viewParams['records'] = $records;
        $this->viewParams['snapshotSignatureStatuses'] = $this->signatureStatuses(
            $records->map(fn (RestoreRecord $record) => $record->preRestoreBackup)->filter()->all()
        );
        $this->viewParams['modeData'] = AdminModeHelper::getViewModeData('settings.systems.backup.restores');

        return view('admin::settings.systems.backup.restores', $this->viewParams);
    }

    /**
     * Backup settings screen
     */
    public function settings()
    {
        $this->viewParams['availableTargets'] = $this->backupService->getAvailableTargets();
        $this->viewParams['defaultTargets'] = $this->resolveDefaultTargets();
        $this->viewParams['defaultRetentionDays'] = $this->resolveDefaultRetentionDays();
        $this->viewParams['excludeNodeModules'] = $this->resolveExclusionFlag(self::SETTING_EXCLUDE_NODE_MODULES);
        $this->viewParams['excludeVendor'] = $this->resolveExclusionFlag(self::SETTING_EXCLUDE_VENDOR);

        $schedule = app(BackupSchedule::class);
        $this->viewParams['scheduleEnabled'] = $schedule->enabled();
        $this->viewParams['scheduleFrequency'] = $schedule->frequency();
        $this->viewParams['scheduleTargets'] = $schedule->targets();
        $this->viewParams['scheduleRetentionDays'] = $schedule->retentionDays();
        $this->viewParams['scheduleRunAt'] = BackupSchedule::RUN_AT;
        $this->viewParams['modeData'] = AdminModeHelper::getViewModeData('settings.systems.backup.settings');

        return view('admin::settings.systems.backup.settings', $this->viewParams);
    }

    /**
     * Save backup settings
     */
    public function updateSettings(AdminSystemBackupSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        SiteSetting::setValue(self::SETTING_DEFAULT_TARGETS, json_encode(array_values($validated['default_targets'])));

        $retentionDays = $validated['default_retention_days'] ?? null;
        SiteSetting::setValue(
            self::SETTING_DEFAULT_RETENTION_DAYS,
            $retentionDays === null ? '' : (string) $retentionDays,
        );

        // Unchecked toggles are absent from the request entirely
        SiteSetting::setValue(self::SETTING_EXCLUDE_NODE_MODULES, $request->boolean('exclude_node_modules') ? '1' : '0');
        SiteSetting::setValue(self::SETTING_EXCLUDE_VENDOR, $request->boolean('exclude_vendor') ? '1' : '0');

        SiteSetting::setValue(BackupSchedule::SETTING_ENABLED, $request->boolean('schedule_enabled') ? '1' : '0');
        SiteSetting::setValue(BackupSchedule::SETTING_FREQUENCY, $validated['schedule_frequency']);
        SiteSetting::setValue(BackupSchedule::SETTING_TARGETS, json_encode(array_values($validated['schedule_targets'])));

        return redirect()
            ->route('admin.settings.systems.backup.settings')
            ->with('success', __('admin/settings/systems/backup/settings.flash.update_success'));
    }

    /**
     * Get a source-tree exclusion flag (excluded by default when unset)
     */
    private function resolveExclusionFlag(string $settingKey): bool
    {
        $stored = SiteSetting::getValue($settingKey);

        return ! is_string($stored) || $stored === '' || $stored === '1';
    }

    /**
     * Get saved default targets (API default if not set)
     *
     * @return string[]
     */
    private function resolveDefaultTargets(): array
    {
        $stored = SiteSetting::getValue(self::SETTING_DEFAULT_TARGETS);
        if (! is_string($stored) || $stored === '') {
            return $this->backupService->getDefaultTargets();
        }

        $decoded = json_decode($stored, true);
        if (! is_array($decoded) || empty($decoded)) {
            return $this->backupService->getDefaultTargets();
        }

        // Filter to only available targets
        return array_values(array_intersect($decoded, $this->backupService->getAvailableTargets()));
    }

    /**
     * Get saved default retention days
     */
    private function resolveDefaultRetentionDays(): ?int
    {
        $stored = SiteSetting::getValue(self::SETTING_DEFAULT_RETENTION_DAYS);
        if (! is_string($stored) || $stored === '') {
            return null;
        }

        $value = (int) $stored;

        return $value > 0 ? $value : null;
    }

    /**
     * Execute backup
     */
    public function create(AdminSystemBackupCreateRequest $request, AdminBackupRun $run): RedirectResponse
    {
        $validated = $request->validated();

        $options = [];
        if (! empty($validated['retention_days'])) {
            $options['retention_days'] = (int) $validated['retention_days'];
        }

        // Archiving a large media library outlasts the web server's timeout,
        // so the backup runs detached and the list shows how it goes (#1323).
        // Where no process can be started it is created here, as before.
        $phpBinary = $this->backgroundPhpBinary();
        if ($phpBinary !== null) {
            if (! $run->tryStart($validated['targets'])) {
                return redirect()
                    ->route('admin.settings.systems.backup.index')
                    ->with('warning', __('admin/settings/systems/backup/index.run.already_running'));
            }

            $this->spawnDetachedProcess($this->backupCommand($phpBinary, $validated['targets'], $options['retention_days'] ?? null));

            return redirect()->route('admin.settings.systems.backup.index');
        }

        $result = $this->backupService->backup($validated['targets'], $options);

        if (! $result->success) {
            return redirect()
                ->route('admin.settings.systems.backup.index')
                ->with('error', __('admin/settings/systems/backup/index.flash.create_failed', ['error' => $result->error]));
        }

        return redirect()
            ->route('admin.settings.systems.backup.index')
            ->with('success', __('admin/settings/systems/backup/index.flash.create_success', [
                'size' => $this->formatBytes($result->fileSize ?? 0),
                'duration' => round($result->duration ?? 0, 2),
            ]));
    }

    /**
     * The PHP CLI to run a detached command with, or null when this server
     * cannot start one.
     */
    protected function backgroundPhpBinary(): ?string
    {
        if (! function_exists('exec')) {
            return null;
        }

        // Under PHP-FPM, PHP_BINARY points at the FPM binary.
        return (new PhpExecutableFinder())->find(false) ?: null;
    }

    /**
     * @param  string[]  $targets
     */
    private function backupCommand(string $phpBinary, array $targets, ?int $retentionDays): string
    {
        $arguments = ['--admin-run', '--targets='.implode(',', $targets)];
        if ($retentionDays !== null) {
            $arguments[] = '--retention='.$retentionDays;
        }
        // Recorded in the audit log; the detached process has no session.
        $memberId = AdminHelper::getMember()?->id;
        if ($memberId !== null) {
            $arguments[] = '--applied-by='.$memberId;
        }

        return sprintf(
            'nohup %s %s dls:backup:create %s --no-interaction >> %s 2>&1 &',
            escapeshellarg($phpBinary),
            escapeshellarg(base_path('artisan')),
            implode(' ', array_map('escapeshellarg', $arguments)),
            escapeshellarg(storage_path('logs/backup.log'))
        );
    }

    /**
     * Separate so that tests can see the command without running it.
     */
    protected function spawnDetachedProcess(string $command): void
    {
        exec($command);
    }

    /**
     * Show the outcome of a detached backup on the page being rendered.
     *
     * @param  array{success: bool, file_size: int, duration: float, error: ?string}  $result
     */
    private function flashRunResult(array $result): void
    {
        if ($result['success']) {
            session()->now('success', __('admin/settings/systems/backup/index.flash.create_success', [
                'size' => $this->formatBytes($result['file_size']),
                'duration' => round($result['duration'], 2),
            ]));

            return;
        }

        session()->now('error', __('admin/settings/systems/backup/index.flash.create_failed', [
            'error' => $result['error'] ?? __('admin/settings/systems/backup/index.run.lost'),
        ]));
    }

    /**
     * Delete backup
     */
    public function destroy(BackupRecord $backup): RedirectResponse
    {
        $deleted = $this->backupService->delete($backup);

        if (! $deleted) {
            return redirect()
                ->route('admin.settings.systems.backup.index')
                ->with('error', __('admin/settings/systems/backup/index.flash.delete_failed'));
        }

        return redirect()
            ->route('admin.settings.systems.backup.index')
            ->with('success', __('admin/settings/systems/backup/index.flash.delete_success'));
    }

    /**
     * Restore from backup
     */
    public function restore(Request $request, BackupRecord $backup, CoreRestoreService $coreRestore): RedirectResponse
    {
        // The confirmation for a backup whose signature does not verify
        // says so and sends this flag; the service records it (#635).
        $allowUnverified = $request->boolean('allow_unverified_signature');
        $signatureArgument = $allowUnverified ? ['--allow-unverified-signature'] : [];

        if ($backup->status !== BackupRecord::STATUS_COMPLETED) {
            return redirect()
                ->route('admin.settings.systems.backup.index')
                ->with('error', __('admin/settings/systems/backup/index.flash.restore_unavailable'));
        }

        // Restoring a backup whose composer.lock differs from the installed
        // one winds PHP dependencies back, so the matching vendor/ must be
        // re-fetched from the old release (the backup excludes vendor/ by
        // design). That is a heavy, network-bound, maintenance-mode
        // operation — running it inside this web request would 504 and
        // break concurrent traffic — so it is dispatched to a detached
        // process, exactly like a core update.
        if ($coreRestore->crossesDependencyBoundary($backup)) {
            return $this->startDetachedRestore(
                [(string) $backup->id, '--force', '--refetch-vendor', ...$signatureArgument],
                'admin/settings/systems/backup/index.flash.restore_dependency_started',
            );
        }

        // Restoring core source, plugins or themes replaces the code this
        // request is running, file by file. Done inline, the request could
        // die half-way and every concurrent request ran a half-written tree.
        // Run it detached under maintenance mode instead (security review X5).
        if ($coreRestore->restoresCode($backup)) {
            return $this->startDetachedRestore(
                [(string) $backup->id, '--force', ...$signatureArgument],
                'admin/settings/systems/backup/index.flash.restore_code_started',
            );
        }

        $result = $this->restoreService->restore($backup, [], $allowUnverified
            ? [CoreRestoreService::OPTION_ALLOW_UNVERIFIED_SIGNATURE => true]
            : []);

        if (! $result->success) {
            return redirect()
                ->route('admin.settings.systems.backup.index')
                ->with('error', __('admin/settings/systems/backup/index.flash.restore_failed', ['error' => $result->error]));
        }

        return redirect()
            ->route('admin.settings.systems.backup.restores')
            ->with('success', __('admin/settings/systems/backup/index.flash.restore_success', [
                'duration' => round($result->duration ?? 0, 2),
            ]));
    }

    /**
     * Signature state of each record, keyed by its id (#635).
     *
     * @param  array<int, BackupRecord>  $records
     * @return array<int, string>
     */
    private function signatureStatuses(array $records): array
    {
        $signer = app(BackupArchiveSigner::class);
        $statuses = [];
        foreach ($records as $record) {
            $statuses[$record->id] = $signer->check($record);
        }

        return $statuses;
    }

    /**
     * Records whose restore would mix core versions, keyed by id (#1322).
     *
     * @param  array<int, BackupRecord>  $records
     * @return array<int, array{backup: string, site: string}>
     */
    private function versionMismatches(array $records): array
    {
        $check = app(BackupVersionCheck::class);
        $mismatches = [];
        foreach ($records as $record) {
            $mismatch = $check->mismatch($record);
            if ($mismatch !== null) {
                $mismatches[$record->id] = $mismatch;
            }
        }

        return $mismatches;
    }

    /**
     * Dispatch a restore to a detached `dls:backup:restore` process, which
     * runs it under maintenance mode -- for a dependency-crossing restore it
     * also re-fetches and swaps the matching vendor/. The site serves the
     * maintenance page, which auto-refreshes, until the restore finishes.
     *
     * @param  list<string>  $arguments  Arguments for dls:backup:restore
     */
    private function startDetachedRestore(array $arguments, string $flashKey, string $route = 'admin.settings.systems.backup.index'): RedirectResponse
    {
        if (! function_exists('exec')) {
            return redirect()
                ->route($route)
                ->with('error', __('admin/settings/systems/backup/index.flash.restore_exec_disabled'));
        }

        // Under PHP-FPM, PHP_BINARY points at the FPM binary; resolve the
        // CLI php so the detached artisan command actually runs.
        $phpBinary = (new PhpExecutableFinder())->find(false);
        if (! $phpBinary) {
            return redirect()
                ->route($route)
                ->with('error', __('admin/settings/systems/backup/index.flash.restore_php_cli_not_found'));
        }

        $command = sprintf(
            'nohup %s %s dls:backup:restore %s > %s 2>&1 &',
            escapeshellarg($phpBinary),
            escapeshellarg(base_path('artisan')),
            implode(' ', array_map('escapeshellarg', $arguments)),
            escapeshellarg(storage_path('logs/backup-restore.log'))
        );
        exec($command);

        return redirect()
            ->route('admin.settings.systems.backup.restores')
            ->with('success', __($flashKey));
    }

    /**
     * Rollback restore
     */
    public function rollback(Request $request, RestoreRecord $restore, CoreRestoreService $coreRestore): RedirectResponse
    {
        $allowUnverified = $request->boolean('allow_unverified_signature');

        if (! $restore->canRollback()) {
            return redirect()
                ->route('admin.settings.systems.backup.restores')
                ->with('error', __('admin/settings/systems/backup/restores.flash.rollback_unavailable'));
        }

        // Undoing a restore puts the pre-restore snapshot back, which holds
        // code whenever the restore did: same detached path as restore().
        if ($restore->preRestoreBackup && $coreRestore->restoresCode($restore->preRestoreBackup)) {
            return $this->startDetachedRestore(
                ['--rollback-of='.$restore->id, '--force', ...($allowUnverified ? ['--allow-unverified-signature'] : [])],
                'admin/settings/systems/backup/restores.flash.rollback_code_started',
                'admin.settings.systems.backup.restores',
            );
        }

        // The contract's rollback() takes no options; core's does.
        $result = $allowUnverified && $this->restoreService instanceof CoreRestoreService
            ? $this->restoreService->rollback($restore, [CoreRestoreService::OPTION_ALLOW_UNVERIFIED_SIGNATURE => true])
            : $this->restoreService->rollback($restore);

        if (! $result->success) {
            return redirect()
                ->route('admin.settings.systems.backup.restores')
                ->with('error', __('admin/settings/systems/backup/restores.flash.rollback_failed', ['error' => $result->error]));
        }

        return redirect()
            ->route('admin.settings.systems.backup.restores')
            ->with('success', __('admin/settings/systems/backup/restores.flash.rollback_success', [
                'duration' => round($result->duration ?? 0, 2),
            ]));
    }

    /**
     * Download backup file
     */
    public function download(BackupRecord $backup): BinaryFileResponse|RedirectResponse
    {
        if ($backup->status === BackupRecord::STATUS_DELETED || ! $backup->file_path || ! file_exists($backup->file_path)) {
            return redirect()
                ->route('admin.settings.systems.backup.index')
                ->with('error', __('admin/settings/systems/backup/index.flash.download_failed'));
        }

        return response()->download($backup->file_path, $backup->file_name);
    }

    /**
     * Convert byte size to human-readable format
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes === 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);

        return round($bytes / pow(1024, $i), $i > 0 ? 2 : 0).' '.$units[$i];
    }
}
