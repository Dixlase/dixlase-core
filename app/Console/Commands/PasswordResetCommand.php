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
use App\Facades\Audit;
use App\Models\Member;
use App\Models\MemberLoginAttempt;
use App\Services\PasswordService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Password emergency recovery command (break glass)
 *
 * Sets a new password for a member who cannot use the reset by e-mail, for
 * example because the site cannot send mail.
 *
 * The password is only read from a hidden prompt. There is no option for it:
 * an option would leave it in the shell history and in the process list.
 */
class PasswordResetCommand extends Command
{
    use AnnouncesRenamedName;

    /** The name before #1404, kept until GA */
    protected $aliases = ['security:reset-password'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dls:security:reset-password
                            {--member= : Member ID, email or account name}
                            {--reason= : Reason for the reset (required)}
                            {--force : Skip confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Emergency password reset for a member (break-glass)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $identifier = (string) ($this->option('member') ?: $this->ask(__('admin/command/reset-password.member_prompt')));
        if ($identifier === '') {
            $this->error(__('admin/command/reset-password.member_required'));

            return self::FAILURE;
        }

        $member = $this->findMember($identifier);
        if ($member === null) {
            $this->error(__('admin/command/reset-password.member_not_found', ['identifier' => $identifier]));

            return self::FAILURE;
        }

        $reason = (string) ($this->option('reason') ?: $this->ask(__('admin/command/reset-password.reason_prompt')));
        if ($reason === '') {
            $this->error(__('admin/command/reset-password.reason_required'));

            return self::FAILURE;
        }

        $email = $member->getAttribute('email');
        $accountName = $member->getAttribute('account_name');
        $name = $member->getAttribute('display_name') ?? $accountName;

        $this->warn(__('admin/command/reset-password.warning'));
        if (! $this->option('force') && ! $this->confirm(__('admin/command/reset-password.confirm', ['name' => $name, 'email' => $email]))) {
            $this->info(__('admin/command/reset-password.cancelled'));

            return self::SUCCESS;
        }

        $validator = Validator::make([
            'password' => $this->secret(__('admin/command/reset-password.password_prompt')),
            'password_confirmation' => $this->secret(__('admin/command/reset-password.password_confirmation_prompt')),
        ], ['password' => PasswordService::memberPasswordRules()]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        PasswordService::replacePassword($member, $validator->validated()['password']);

        // The failures that led here must not keep the member out.
        foreach (array_filter([$email, $accountName]) as $loginName) {
            MemberLoginAttempt::clearFailedAttempts($loginName);
        }

        // Not the framework's PasswordReset event: its audit entry names the
        // member as the one who reset the password.
        Audit::logSecurity('password_emergency_reset', [
            'severity' => 'critical',
            'outcome' => 'success',
            'context' => [
                'member_id' => $member->getKey(),
                'member_email' => $email,
                'reason' => $reason,
                'triggered_by' => 'cli',
            ],
        ]);

        $this->info(__('admin/command/reset-password.success', ['name' => $name]));

        return self::SUCCESS;
    }

    private function findMember(string $identifier): ?Member
    {
        $byId = ctype_digit($identifier) ? Member::find((int) $identifier) : null;

        return $byId
            ?? Member::where('email', $identifier)->first()
            ?? Member::where('account_name', $identifier)->first();
    }
}
