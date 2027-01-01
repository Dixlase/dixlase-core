<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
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

namespace App\DTO\Ai;

use InvalidArgumentException;

/**
 * Instructions written by the operator or by an extension's own code.
 *
 * Only text the site itself authored belongs here. Anything that arrived
 * from a visitor, a member, stored content or another system goes in an
 * `UntrustedInput` instead, so a provider can keep the two apart.
 */
final readonly class TrustedPrompt
{
    /**
     * @param  string  $text  The instructions
     * @param  string  $source  Who wrote them: 'core' or the slug of the extension
     */
    public function __construct(
        public string $text,
        public string $source = 'core',
    ) {
        if (trim($text) === '') {
            throw new InvalidArgumentException('A trusted prompt cannot be empty.');
        }
    }
}
