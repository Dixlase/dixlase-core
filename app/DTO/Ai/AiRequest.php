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
 * One call to an AI model, as passed to `AiGatewayInterface::invoke()`.
 *
 * The instructions and the input have different types on purpose: the
 * signature itself keeps text the site wrote apart from text it received.
 */
final readonly class AiRequest
{
    /**
     * @var list<UntrustedInput>
     */
    public array $inputs;

    /**
     * @param  TrustedPrompt  $instructions  What the model is asked to do
     * @param  array<array-key, UntrustedInput>  $inputs  The material it works on (stored as a list)
     * @param  string  $purpose  Why the call is made, recorded in the audit log (lower_snake_case, e.g. 'summarize_post')
     * @param  string|null  $extension  Slug of the calling extension; null when core calls
     * @param  string|null  $model  A model the caller prefers; the provider may ignore it
     * @param  int|null  $maxOutputTokens  Upper bound on the length of the answer
     * @param  array<string, scalar|null>  $options  Provider-specific options
     */
    public function __construct(
        public TrustedPrompt $instructions,
        array $inputs = [],
        public string $purpose = 'unspecified',
        public ?string $extension = null,
        public ?string $model = null,
        public ?int $maxOutputTokens = null,
        public array $options = [],
    ) {
        foreach ($inputs as $input) {
            if (! $input instanceof UntrustedInput) {
                throw new InvalidArgumentException('Every input must be an UntrustedInput.');
            }
        }
        if ($maxOutputTokens !== null && $maxOutputTokens < 1) {
            throw new InvalidArgumentException('maxOutputTokens must be at least 1.');
        }

        $this->inputs = array_values($inputs);
    }
}
