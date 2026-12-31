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

namespace App\Contracts\Ai;

use App\DTO\Ai\AiRequest;
use App\DTO\Ai\AiResponse;
use App\Exceptions\Ai\AiUnavailableException;

/**
 * The single entry point through which core and extensions call an AI model.
 *
 * Callers never talk to a provider directly. Going through the gateway is
 * what lets core apply the site-wide kill switch (`config('ai.enabled')`),
 * record every call in the audit log, and later enforce permissions and
 * cost limits without changing any caller.
 *
 * The default binding is `App\Services\Ai\DefaultAiGateway`. With the kill
 * switch off (the default) or no provider registered, `isAvailable()` is
 * false and `invoke()` throws, so a site that does nothing sees no change.
 */
interface AiGatewayInterface
{
    /**
     * Whether a call made now could reach a provider.
     *
     * False when the kill switch is off or no usable provider is registered.
     * Callers should check this first and hide or disable their AI feature
     * instead of catching the exception.
     */
    public function isAvailable(): bool;

    /**
     * Send a request to the provider and return its answer.
     *
     * @throws AiUnavailableException when the kill switch is off or no usable provider is registered
     */
    public function invoke(AiRequest $request): AiResponse;
}
