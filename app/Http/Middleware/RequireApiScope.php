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

use App\Models\ApiKey;
use App\Support\Api\ApiErrorResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Require scopes of the API key that authenticated the request.
 *
 * Runs after the `plugin.api` group, whose AuthenticateApiKey takes no
 * scope, so a route can ask for one without authenticating twice:
 *
 *   Route::middleware(['plugin.api', 'api.scope:read:content'])
 *
 * The refusal is the one AuthenticateApiKey gives for a missing scope.
 */
class RequireApiScope
{
    /**
     * @param  string  ...$scopes  Required scopes
     */
    public function handle(Request $request, Closure $next, string ...$scopes): Response
    {
        $apiKey = $request->attributes->get('api_key');

        if (! $apiKey instanceof ApiKey) {
            return ApiErrorResponse::make(
                code: 'missing_credentials',
                status: 401,
                message: 'API key not provided.',
            );
        }

        foreach ($scopes as $scope) {
            if (! $apiKey->hasScope($scope)) {
                return ApiErrorResponse::make(
                    code: 'insufficient_scope',
                    status: 403,
                    message: "Required scope '{$scope}' is missing.",
                    details: ['required_scope' => $scope],
                );
            }
        }

        return $next($request);
    }
}
