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

/**
 * Text the model works on but must not take instructions from.
 *
 * A contact-form message, a post's body, a search query: anything the site
 * did not write itself. A provider passes it to the model as data, kept
 * apart from the `TrustedPrompt`.
 */
final readonly class UntrustedInput
{
    /** Typed by a visitor who is not signed in */
    public const ORIGIN_VISITOR = 'visitor';

    /** Typed by a signed-in member */
    public const ORIGIN_MEMBER = 'member';

    /** Read from content stored on the site */
    public const ORIGIN_CONTENT = 'content';

    /** Received from another system (a feed, an API, a file) */
    public const ORIGIN_EXTERNAL = 'external';

    /**
     * @param  string  $text  The input
     * @param  string  $origin  Where it came from (one of the ORIGIN_* constants, or another lower_snake_case word)
     * @param  string|null  $label  Optional name for the input, e.g. 'message' or 'post_body'
     */
    public function __construct(
        public string $text,
        public string $origin = self::ORIGIN_EXTERNAL,
        public ?string $label = null,
    ) {}
}
