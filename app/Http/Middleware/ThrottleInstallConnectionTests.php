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

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rate limit the installation wizard's connection tests per IP.
 *
 * The database and mail tests open a connection to a host and port the
 * caller chooses, and before installation anyone who reaches the site can
 * call them. The three routes share one counter, and a refusal answers in
 * the JSON shape the wizard's scripts read (`success` / `message`), in the
 * wizard's language, rather than through the framework's throttle
 * exception, whose JSON rendering the wizard does not understand.
 */
class ThrottleInstallConnectionTests
{
    /**
     * Connection tests a minute that one IP may run, all three routes together.
     */
    public const PER_MINUTE = 10;

    public function handle(Request $request, Closure $next): Response
    {
        $key = 'install-connection-test|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::PER_MINUTE)) {
            $seconds = RateLimiter::availableIn($key);

            if (session()->has('install_locale')) {
                app()->setLocale((string) session('install_locale'));
            }

            return response()->json([
                'success' => false,
                'message' => __('install/common.connection_test_throttled', ['seconds' => $seconds]),
            ], 429, ['Retry-After' => (string) $seconds]);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
