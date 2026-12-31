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

use App\Contracts\Plugin\PluginCapabilityInterface;
use App\DTO\Ai\AiRequest;
use App\DTO\Ai\AiResponse;

/**
 * A plugin that connects Dixlase to an AI model implements this.
 *
 * Register the implementation with the `plugin.capabilities` tag. The plugin
 * must declare `permissions.ai.provide` in `plugin.json`; without it the
 * gateway does not use the provider. Providers are called only by the
 * gateway — never call another plugin's provider directly.
 *
 * The provider receives the trusted instructions and the untrusted input
 * separately (see `AiRequest`) and must keep them apart in whatever it sends
 * to the model, so text from a visitor cannot pose as the operator's prompt.
 */
interface AiProviderInterface extends PluginCapabilityInterface
{
    /**
     * Permission a plugin must declare for its provider to be used.
     */
    public const REQUIRED_PERMISSION = 'ai.provide';

    /**
     * A stable identifier for this provider, recorded in the audit log
     * (lower-kebab-case, e.g. 'example-provider').
     */
    public function getProviderId(): string;

    /**
     * Send the request to the model and return its answer.
     *
     * Throw on failure; the gateway records the failure and rethrows it.
     */
    public function invoke(AiRequest $request): AiResponse;
}
