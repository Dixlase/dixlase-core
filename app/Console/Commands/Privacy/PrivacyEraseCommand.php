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

namespace App\Console\Commands\Privacy;

use App\Console\Commands\Privacy\Concerns\WorksWithPrivacy;
use App\Enums\PluginPrivacy\DeletionMode;
use App\Services\Privacy\ErasureNotRecordedException;
use App\Services\Privacy\UserPrivacyEraser;
use Illuminate\Console\Command;

/**
 * Erase a member's personal data (#1424) through every privacy provider,
 * as the admin panel's privacy screen does. The erasure is recorded in the
 * audit log under the acting super admin.
 */
class PrivacyEraseCommand extends Command
{
    use WorksWithPrivacy;

    protected $signature = 'dls:privacy:erase
                            {member : The member, by ID, e-mail address or account name (deleted members too)}
                            {--mode= : anonymize, soft_delete or hard_delete}
                            {--scope=site : site (the current site) or network (every site)}
                            {--as= : The super admin doing the erasure (ID, e-mail address or account name)}
                            {--force : Erase without asking}
                            {--json : Print each provider\'s result as JSON}';

    protected $description = 'Erase a member\'s personal data';

    public function handle(UserPrivacyEraser $eraser): int
    {
        $actor = $this->resolveSuperAdmin();
        if ($actor === null) {
            return self::FAILURE;
        }

        $mode = DeletionMode::tryFrom((string) $this->option('mode'));
        if ($mode === null) {
            $this->error(__('admin/command/privacy.invalid_mode', ['mode' => (string) $this->option('mode')]));

            return self::FAILURE;
        }

        $siteId = $this->scopeSiteId();
        if ($siteId === false) {
            return self::FAILURE;
        }

        $member = $this->findSubject((string) $this->argument('member'));
        if ($member === null) {
            $this->error(__('admin/command/privacy.member_not_found', ['identifier' => (string) $this->argument('member')]));

            return self::FAILURE;
        }

        // With --json --force nothing but the JSON is printed
        if (! ($this->option('json') && $this->option('force'))) {
            $this->warn(__('admin/command/privacy.about_to_erase', [
                'id' => $member->getKey(),
                'email' => (string) $member->getAttribute('email'),
                'mode' => $mode->value,
                'scope' => $siteId === null ? 'network' : 'site '.$siteId,
            ]));
        }
        if (! $this->option('force') && ! $this->confirm(__('admin/command/privacy.confirm_erase'))) {
            $this->info(__('admin/command/privacy.cancelled'));

            return self::FAILURE;
        }

        try {
            $results = $eraser->erase((int) $member->getKey(), $mode, $siteId, $actor);
        } catch (ErasureNotRecordedException) {
            $this->error(__('admin/command/privacy.not_recorded'));

            return self::FAILURE;
        }

        $rows = [];
        $failed = false;
        foreach ($results as $result) {
            $failed = $failed || $result->hasErrors();
            $rows[] = [
                'provider' => $result->providerKey,
                'deleted' => $result->deletedRecords,
                'anonymized' => $result->anonymizedRecords,
                'errors' => array_values($result->errors),
            ];
        }

        if ($this->option('json')) {
            $this->line((string) json_encode(['member' => $member->getKey(), 'mode' => $mode->value, 'providers' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        } else {
            $this->table(
                [__('admin/command/privacy.col_provider'), __('admin/command/privacy.col_deleted'), __('admin/command/privacy.col_anonymized'), __('admin/command/privacy.col_errors')],
                array_map(fn (array $row): array => [$row['provider'], $row['deleted'], $row['anonymized'], implode('; ', $row['errors'])], $rows),
            );
            $failed
                ? $this->error(__('admin/command/privacy.erased_with_errors'))
                : $this->info(__('admin/command/privacy.erased', ['id' => $member->getKey()]));
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
