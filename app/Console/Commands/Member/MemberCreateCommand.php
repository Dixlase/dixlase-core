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

declare(strict_types=1);

namespace App\Console\Commands\Member;

use App\Actions\Member\CreateMemberAction;
use App\Console\Commands\Member\Concerns\WorksWithMembers;
use App\Enums\Locale;
use App\Enums\MemberStatus;
use App\Enums\Permission;
use App\Models\Member;
use App\Services\MailServerValidatorService;
use App\Services\Member\MemberHierarchyGuard;
use App\Services\PasswordService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Add a member (#1412), through the action the admin panel uses, so the
 * role hierarchy and the audit log apply.
 *
 * The password is only read from a hidden prompt: an option would leave it
 * in the shell history and in the process list. Where no one can type it
 * (a script, an AI agent), --send-password-link sets a password nobody
 * knows and e-mails the member a link to choose their own.
 */
class MemberCreateCommand extends Command
{
    use WorksWithMembers;

    protected $signature = 'dls:member:create
                            {account_name : The login name (letters and digits, 3 to 20)}
                            {email : The e-mail address}
                            {--role= : super_admin, admin, editor, contributor or guest}
                            {--display-name= : The name shown in the admin panel}
                            {--locale= : ja or en (the site default when left out)}
                            {--description= : A note about the member}
                            {--inactive : Create the member without letting them sign in yet}
                            {--send-password-link : E-mail a link to set the password instead of asking for it}
                            {--as= : The member the addition is recorded under (ID, e-mail address or account name)}
                            {--dry-run : Check the input without adding the member}
                            {--json : Print the new member as JSON}';

    protected $description = 'Add a member';

    public function handle(): int
    {
        $actor = $this->resolveActor(Permission::MEMBERS_CREATE);
        if ($actor === null) {
            return self::FAILURE;
        }

        $role = $this->parseRole((string) $this->option('role'));
        if ($role === null) {
            $this->error(__('admin/members/member_command.'.((string) $this->option('role') === '' ? 'role_required' : 'invalid_role'), ['role' => (string) $this->option('role')]));

            return self::FAILURE;
        }

        $data = [
            'account_name' => (string) $this->argument('account_name'),
            'email' => (string) $this->argument('email'),
            'display_name' => $this->option('display-name') !== null ? (string) $this->option('display-name') : null,
            'description' => $this->option('description') !== null ? (string) $this->option('description') : null,
            'locale' => $this->option('locale') !== null ? (string) $this->option('locale') : null,
            'role' => $role->value,
        ];

        $validator = Validator::make($data, [
            'account_name' => ['required', 'string', 'alpha_num', 'min:3', 'max:20',
                Rule::unique('members', 'account_name')->whereNull('deleted_at')],
            'email' => ['required', 'email', Rule::unique('members', 'email')->whereNull('deleted_at')],
            'display_name' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'locale' => ['nullable', Rule::in(Locale::values())],
        ]);
        if (! $this->attempt(function () use ($validator, $actor, $role): void {
            $validator->validate();
            MemberHierarchyGuard::assertCanAssignRole($actor->getMember(), $role->value);
        })) {
            return self::FAILURE;
        }

        $sendLink = (bool) $this->option('send-password-link');
        if ($sendLink && ! MailServerValidatorService::isMailServerTested()) {
            $this->error(__('admin/members/member_command.mail_not_ready'));

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info(__('admin/members/member_command.would_create', ['account' => $data['account_name'], 'email' => $data['email'], 'role' => $role->translationKey()]));

            return self::SUCCESS;
        }

        if ($sendLink) {
            $data['password'] = Str::password(40);
            // The link proves the address when it is used, so no second
            // verification e-mail is sent
            $data['email_verified'] = '1';
        } else {
            if (! $this->input->isInteractive()) {
                $this->error(__('admin/members/member_command.password_needs_prompt'));

                return self::FAILURE;
            }
            $passwordValidator = Validator::make([
                'password' => $this->secret(__('admin/members/member_command.password_prompt')),
                'password_confirmation' => $this->secret(__('admin/members/member_command.password_confirmation_prompt')),
            ], ['password' => PasswordService::memberPasswordRules()]);
            if (! $this->attempt(fn () => $passwordValidator->validate())) {
                return self::FAILURE;
            }
            $data['password'] = (string) $passwordValidator->validated()['password'];
        }

        $data['appearance'] = 0;
        $data['status'] = ($this->option('inactive') ? MemberStatus::Inactive : MemberStatus::Active)->value;
        $data = array_filter($data, fn ($value): bool => $value !== null);

        $result = null;
        if (! $this->attempt(function () use (&$result, $actor, $data): void {
            $result = app(CreateMemberAction::class)->execute($actor, $data);
        })) {
            return self::FAILURE;
        }

        $member = Member::where('email', $data['email'])->whereNull('deleted_at')->firstOrFail();

        $linkSent = false;
        if ($sendLink) {
            $linkSent = Password::broker('members')->sendResetLink(['email' => $data['email']]) === Password::RESET_LINK_SENT;
            if (! $linkSent) {
                $this->warn(__('admin/members/member_command.link_failed'));
            }
        }

        if ($this->option('json')) {
            $this->printJson(array_merge($this->describe($member), [
                'verification_email_sent' => (bool) ($result?->metadata['email_sent'] ?? false),
                'password_link_sent' => $linkSent,
            ]));

            return self::SUCCESS;
        }

        $this->info(__('admin/members/member_command.created', ['id' => $member->getKey(), 'account' => $data['account_name']]));
        if ($linkSent) {
            $this->line(__('admin/members/member_command.link_sent', ['email' => $data['email']]));
        } elseif ($result?->metadata['email_sent'] ?? false) {
            $this->line(__('admin/members/member_command.verification_sent', ['email' => $data['email']]));
        }

        return $linkSent || ! $sendLink ? self::SUCCESS : self::FAILURE;
    }
}
