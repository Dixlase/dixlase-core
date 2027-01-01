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
 * The model's answer to an `AiRequest`.
 *
 * The text is model output: treat it as untrusted when displaying or storing
 * it (escape it, and review it before it is published).
 */
final readonly class AiResponse
{
    /** The model finished its answer */
    public const FINISH_COMPLETE = 'complete';

    /** The answer was cut off at the length limit */
    public const FINISH_LENGTH = 'length';

    /** The model or the provider refused to answer */
    public const FINISH_REFUSED = 'refused';

    /**
     * @param  string  $text  The answer
     * @param  string  $providerId  The provider that answered
     * @param  AiUsage  $usage  What the call consumed
     * @param  string|null  $model  The model that answered, when the provider reports it
     * @param  string  $finishReason  One of the FINISH_* constants
     */
    public function __construct(
        public string $text,
        public string $providerId,
        public AiUsage $usage = new AiUsage(),
        public ?string $model = null,
        public string $finishReason = self::FINISH_COMPLETE,
    ) {}
}
