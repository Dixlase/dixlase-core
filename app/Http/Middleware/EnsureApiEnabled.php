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

namespace App\Http\Middleware;

use App\Contracts\Repositories\ApiSettingRepositoryInterface;
use App\Support\Api\ApiErrorResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses every keyed API request while "Enable API" is off.
 *
 * Runs in the `plugin.api` group before the key is looked up, so a switched
 * off API does no key lookup and counts nothing. The public group
 * (`plugin.api.public`, and core's `/api/v1/health`) is not affected: it
 * serves what a site publishes to everyone, such as its public keys.
 */
class EnsureApiEnabled
{
    public function __construct(
        protected ApiSettingRepositoryInterface $settings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! filter_var($this->settings->get('api_enabled', false), FILTER_VALIDATE_BOOLEAN)) {
            return ApiErrorResponse::make(
                code: 'api_disabled',
                status: 503,
                message: 'The API is disabled on this site.',
            );
        }

        return $next($request);
    }
}
