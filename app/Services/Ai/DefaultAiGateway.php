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

namespace App\Services\Ai;

use App\Contracts\Ai\AiGatewayInterface;
use App\Contracts\Ai\AiProviderInterface;
use App\DTO\Ai\AiRequest;
use App\DTO\Ai\AiResponse;
use App\Exceptions\Ai\AiUnavailableException;
use App\Facades\Audit;
use App\Models\AuditLog;
use App\Services\Plugin\PluginServiceResolver;
use Throwable;

/**
 * Default AI gateway: the kill switch, provider resolution and the audit row.
 *
 * Permission checks for callers and cost limits are not enforced yet; they
 * attach here later without changing `AiGatewayInterface`. With the switch
 * off or no provider registered, nothing is called and nothing is written.
 */
class DefaultAiGateway implements AiGatewayInterface
{
    public function __construct(
        protected PluginServiceResolver $resolver,
    ) {}

    public function isAvailable(): bool
    {
        return $this->enabled() && $this->provider() !== null;
    }

    public function invoke(AiRequest $request): AiResponse
    {
        if (! $this->enabled()) {
            throw new AiUnavailableException(AiUnavailableException::REASON_DISABLED);
        }

        $provider = $this->provider();
        if ($provider === null) {
            throw new AiUnavailableException(AiUnavailableException::REASON_NO_PROVIDER);
        }

        try {
            $response = $provider->invoke($request);
        } catch (Throwable $e) {
            $this->audit($request, $provider, AuditLog::OUTCOME_FAILURE, null, $e);

            throw $e;
        }

        $this->audit($request, $provider, AuditLog::OUTCOME_SUCCESS, $response);

        return $response;
    }

    protected function enabled(): bool
    {
        return (bool) config('ai.enabled', false);
    }

    protected function provider(): ?AiProviderInterface
    {
        $result = $this->resolver->resolve(AiProviderInterface::class);
        $instance = $result->isResolved() ? $result->instance : null;

        return $instance instanceof AiProviderInterface ? $instance : null;
    }

    /**
     * Record the call. Only its shape is stored — never the prompt or the input.
     */
    protected function audit(
        AiRequest $request,
        AiProviderInterface $provider,
        string $outcome,
        ?AiResponse $response,
        ?Throwable $error = null,
    ): void {
        Audit::logAi(AuditLog::ACTION_AI_INVOKED, [
            'outcome' => $outcome,
            'context' => array_filter([
                'purpose' => $request->purpose,
                'extension' => $request->extension,
                'provider' => $provider->getProviderId(),
                'provider_plugin' => $provider->getPluginSlug(),
                'model' => $response->model ?? $request->model,
                'input_count' => count($request->inputs),
                'input_origins' => array_values(array_unique(array_map(
                    static fn ($input) => $input->origin,
                    $request->inputs,
                ))),
                'finish_reason' => $response?->finishReason,
                'usage' => $response?->usage->toArray(),
                'error' => $error !== null ? $error::class : null,
            ], static fn ($value) => $value !== null),
        ]);
    }
}
