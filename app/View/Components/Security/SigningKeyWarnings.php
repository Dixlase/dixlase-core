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

namespace App\View\Components\Security;

use App\Services\Plugin\SigningKeyWarnings as SigningKeyWarningsService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Signing-key trust warnings on the pages that show extension signature
 * status (#1389). Renders nothing when there is nothing to report.
 */
class SigningKeyWarnings extends Component
{
    /** @var list<array{type: string, key_id: ?string, date: string}> */
    public array $warnings;

    public int $staleAfterDays = SigningKeyWarningsService::STALE_AFTER_DAYS;

    public function __construct(SigningKeyWarningsService $service)
    {
        $this->warnings = $service->all();
    }

    public function shouldRender(): bool
    {
        return $this->warnings !== [];
    }

    public function render(): View
    {
        return view('components.security.signing-key-warnings');
    }
}
