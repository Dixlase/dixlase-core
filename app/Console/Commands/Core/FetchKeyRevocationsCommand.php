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

namespace App\Console\Commands\Core;

use App\Services\Plugin\KeyRevocationService;
use Illuminate\Console\Command;

/**
 * Fetch the signed revocation list from the key-publishing service (#1369).
 *
 * Scheduled daily. A list is stored only when a pinned root key signed it
 * and its serial is not lower than the one in force; anything else leaves
 * the list in force unchanged. An install that cannot reach the service
 * keeps the last list it accepted.
 */
class FetchKeyRevocationsCommand extends Command
{
    protected $signature = 'dls:signing:revocations';

    protected $description = 'Fetch the signed list of revoked signing keys and report the list in force';

    public function handle(KeyRevocationService $revocations): int
    {
        $outcome = $revocations->refresh();

        $this->line(match ($outcome) {
            KeyRevocationService::REFRESH_STORED => 'A newer revocation list was accepted.',
            KeyRevocationService::REFRESH_UNCHANGED => 'The revocation list in force is current.',
            KeyRevocationService::REFRESH_REFUSED => 'The service returned a list that is not signed by a pinned root key, or is older than the one in force. It was ignored.',
            default => 'The revocation list could not be fetched. The list in force is unchanged.',
        });

        $current = $revocations->current();
        if ($current === null) {
            $this->line('No revocation list is in force.');
        } else {
            $this->line(sprintf(
                'In force: serial %d, %d revoked key(s)%s.',
                $current->serial,
                count($current->revokedKeyIds),
                $current->revokedKeyIds === [] ? '' : ': '.implode(', ', $current->revokedKeyIds),
            ));
        }

        return $outcome === KeyRevocationService::REFRESH_REFUSED ? self::FAILURE : self::SUCCESS;
    }
}
