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
 * What one call consumed, so cost limits and reports can be built on it.
 *
 * Cost is in millionths of the currency unit, to avoid floating-point money.
 */
final readonly class AiUsage
{
    /**
     * @param  int  $inputTokens  Tokens sent to the model
     * @param  int  $outputTokens  Tokens the model produced
     * @param  int|null  $costMicros  Cost in millionths of $currency, when the provider knows it
     * @param  string|null  $currency  ISO 4217 code of the cost, e.g. 'USD'
     */
    public function __construct(
        public int $inputTokens = 0,
        public int $outputTokens = 0,
        public ?int $costMicros = null,
        public ?string $currency = null,
    ) {
        if ($inputTokens < 0 || $outputTokens < 0 || ($costMicros !== null && $costMicros < 0)) {
            throw new InvalidArgumentException('Usage figures cannot be negative.');
        }
        if (($costMicros === null) !== ($currency === null)) {
            throw new InvalidArgumentException('A cost needs a currency, and a currency needs a cost.');
        }
    }

    public function totalTokens(): int
    {
        return $this->inputTokens + $this->outputTokens;
    }

    /**
     * @return array{input_tokens: int, output_tokens: int, cost_micros: int|null, currency: string|null}
     */
    public function toArray(): array
    {
        return [
            'input_tokens' => $this->inputTokens,
            'output_tokens' => $this->outputTokens,
            'cost_micros' => $this->costMicros,
            'currency' => $this->currency,
        ];
    }
}
