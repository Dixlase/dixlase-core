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

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Decides where generated URLs take their scheme and host from.
 *
 * @internal For Core use only. Do not reference from plugins/themes
 */
final class UrlRoot
{
    /**
     * Configure the URL generator for the current request.
     *
     * Force HTTPS URL generation when the request is served securely
     * through a reverse proxy. Laravel's asset() / route() helpers default
     * to $request->getScheme(), which returns 'http' when the proxy IP is
     * not yet listed in TRUSTED_PROXIES — the typical situation during the
     * initial installer hit. Honour any of:
     *   - $request->isSecure() (trusted proxies already configured)
     *   - APP_URL declared with the https:// scheme
     *   - X-Forwarded-Proto header present as 'https' on the raw request
     * so the install screens emit https:// asset / form URLs and pass CSP
     * 'self' even before TRUSTED_PROXIES is populated in .env.
     *
     * Once installed, APP_URL is the site's confirmed address, so every
     * generated URL takes its host from it whatever the scheme. Without
     * this, a plain-HTTP site builds links (password reset, e-mail
     * verification) from the request's Host header, which a client
     * controls. Before installation the wizard still needs the request's
     * host, because it prefills APP_URL from it.
     */
    public static function apply(Request $request, string $appUrl, bool $installed): void
    {
        $forwardedProto = (string) $request->headers->get('X-Forwarded-Proto', '');
        $isHttpsContext = $request->isSecure()
            || str_starts_with($appUrl, 'https://')
            || strtolower(trim(explode(',', $forwardedProto)[0] ?? '')) === 'https';

        if ($isHttpsContext) {
            $request->server->set('HTTPS', true);
            URL::forceScheme('https');
        }

        if ($appUrl !== '' && ($isHttpsContext || $installed)) {
            URL::forceRootUrl($appUrl);
        }
    }
}
