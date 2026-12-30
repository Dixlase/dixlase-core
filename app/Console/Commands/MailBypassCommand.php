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

use App\Console\Traits\AnnouncesRenamedName;
use App\Services\MailBypassService;
use Illuminate\Console\Command;

/**
 * Emergency mail sending bypass command (break glass)
 *
 * When the SMTP server fails, temporarily treats the e-mailed two-factor code as
 * unavailable. See MailBypassService for what that changes at login.
 */
class MailBypassCommand extends Command
{
    use AnnouncesRenamedName;

    /** The name before #1404, kept until GA */
    protected $aliases = ['security:mail-bypass'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dls:security:mail-bypass
                            {action=status : Action to perform (enable, disable, status)}
                            {--minutes=30 : Duration in minutes (max 120)}
                            {--scope=two_fa : Scope of bypass (two_fa)}
                            {--reason= : Reason for enabling bypass (required)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Emergency mail bypass for SMTP failure recovery (break-glass)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $action = $this->argument('action');

        return match ($action) {
            'enable' => $this->enableBypass(),
            'disable' => $this->disableBypass(),
            'status' => $this->showStatus(),
            default => $this->invalidAction($action),
        };
    }

    /**
     * Enable mail bypass
     */
    protected function enableBypass(): int
    {
        $minutes = min((int) $this->option('minutes'), 120); // Max 120 minutes
        $scope = $this->option('scope');
        $reason = $this->option('reason');

        // Validate scope. A password reset without an e-mail is not offered:
        // the reset screen is public.
        if (in_array($scope, ['password_reset', 'all'], true)) {
            $this->error(__('admin/command/mail-bypass.password_reset_not_supported'));

            return self::FAILURE;
        }

        if ($scope !== 'two_fa') {
            $this->error(__('admin/command/mail-bypass.invalid_scope', ['scope' => $scope]));

            return self::FAILURE;
        }

        // Require reason
        if (empty($reason)) {
            $reason = $this->ask(__('admin/command/mail-bypass.reason_prompt'));
            if (empty($reason)) {
                $this->error(__('admin/command/mail-bypass.reason_required'));

                return self::FAILURE;
            }
        }

        // Confirm action
        $this->warn(__('admin/command/mail-bypass.warning'));
        $this->newLine();
        $this->line(__('admin/command/mail-bypass.confirm_details', [
            'minutes' => $minutes,
            'scope' => $scope,
            'reason' => $reason,
        ]));
        $this->newLine();

        if (! $this->confirm(__('admin/command/mail-bypass.confirm_enable'))) {
            $this->info(__('admin/command/mail-bypass.cancelled'));

            return self::SUCCESS;
        }

        // Enable bypass
        $result = MailBypassService::enable($minutes, $scope, $reason);

        if ($result) {
            $expiresAt = now()->addMinutes($minutes);

            $this->info(__('admin/command/mail-bypass.enabled', [
                'minutes' => $minutes,
                'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
            ]));

            // Log to audit
            \App\Facades\Audit::logSecurity('mail_bypass_enabled', [
                'severity' => 'critical',
                'outcome' => 'success',
                'context' => [
                    'minutes' => $minutes,
                    'scope' => $scope,
                    'reason' => $reason,
                    'expires_at' => $expiresAt->toIso8601String(),
                    'triggered_by' => 'cli',
                ],
            ]);

            $this->warn(__('admin/command/mail-bypass.security_notice'));

            return self::SUCCESS;
        }

        $this->error(__('admin/command/mail-bypass.enable_failed'));

        return self::FAILURE;
    }

    /**
     * Disable mail bypass
     */
    protected function disableBypass(): int
    {
        if (! MailBypassService::isActive()) {
            $this->info(__('admin/command/mail-bypass.not_active'));

            return self::SUCCESS;
        }

        MailBypassService::disable();

        $this->info(__('admin/command/mail-bypass.disabled'));

        // Log to audit
        \App\Facades\Audit::logSecurity('mail_bypass_disabled', [
            'severity' => 'warning',
            'outcome' => 'success',
            'context' => [
                'triggered_by' => 'cli',
                'manual_disable' => true,
            ],
        ]);

        return self::SUCCESS;
    }

    /**
     * Show bypass status
     */
    protected function showStatus(): int
    {
        $status = MailBypassService::getStatus();

        $this->info(__('admin/command/mail-bypass.status_title'));
        $this->newLine();

        if ($status['active']) {
            $this->warn(__('admin/command/mail-bypass.status_active'));
            $this->table(
                [__('admin/command/mail-bypass.field'), __('admin/command/mail-bypass.value')],
                [
                    [__('admin/command/mail-bypass.scope'), $status['scope']],
                    [__('admin/command/mail-bypass.reason'), $status['reason']],
                    [__('admin/command/mail-bypass.expires_at'), $status['expires_at']],
                    [__('admin/command/mail-bypass.remaining'), $status['remaining_minutes'].' '.__('admin/command/mail-bypass.minutes')],
                    [__('admin/command/mail-bypass.enabled_at'), $status['enabled_at']],
                ]
            );

            $this->newLine();
            $this->warn(__('admin/command/mail-bypass.affected_features'));

            $this->line('  - '.__('admin/command/mail-bypass.feature_two_fa'));
        } else {
            $this->info(__('admin/command/mail-bypass.status_inactive'));
        }

        return self::SUCCESS;
    }

    /**
     * Handle invalid action
     */
    protected function invalidAction(string $action): int
    {
        $this->error(__('admin/command/mail-bypass.invalid_action', ['action' => $action]));
        $this->line(__('admin/command/mail-bypass.valid_actions'));
        $this->line('  - enable   : '.__('admin/command/mail-bypass.action_enable'));
        $this->line('  - disable  : '.__('admin/command/mail-bypass.action_disable'));
        $this->line('  - status   : '.__('admin/command/mail-bypass.action_status'));

        return self::FAILURE;
    }
}
