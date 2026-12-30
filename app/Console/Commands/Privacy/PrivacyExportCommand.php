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
use App\Services\Privacy\UserPrivacyExporter;
use Illuminate\Console\Command;

/**
 * Export a member's personal data (#1424): the same ZIP as the admin
 * panel's privacy screen, with every privacy provider's data and a
 * manifest.
 */
class PrivacyExportCommand extends Command
{
    use WorksWithPrivacy;

    protected $signature = 'dls:privacy:export
                            {member : The member, by ID, e-mail address or account name (deleted members too)}
                            {--scope=site : site (the current site) or network (every site)}
                            {--output= : Where to write the ZIP (privacy-export-member<ID>-<scope>.zip in the current directory when left out)}
                            {--as= : The super admin doing the export (ID, e-mail address or account name)}';

    protected $description = 'Export a member\'s personal data as a ZIP';

    public function handle(UserPrivacyExporter $exporter): int
    {
        if ($this->resolveSuperAdmin() === null) {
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

        $scope = $siteId === null ? 'network' : 'site'.$siteId;
        $output = trim((string) $this->option('output'));
        if ($output === '') {
            $output = getcwd().DIRECTORY_SEPARATOR."privacy-export-member{$member->getKey()}-{$scope}.zip";
        }
        if (is_dir($output) || ! is_dir(dirname($output)) || ! is_writable(dirname($output))) {
            $this->error(__('admin/command/privacy.invalid_output', ['path' => $output]));

            return self::FAILURE;
        }

        $zipPath = $exporter->exportToZip((int) $member->getKey(), $siteId);
        try {
            if (! @copy($zipPath, $output)) {
                $this->error(__('admin/command/privacy.invalid_output', ['path' => $output]));

                return self::FAILURE;
            }
        } finally {
            @unlink($zipPath);
        }

        $this->info(__('admin/command/privacy.exported', ['id' => $member->getKey(), 'path' => $output]));

        return self::SUCCESS;
    }
}
