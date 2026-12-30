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

namespace App\Captcha\Concerns;

use Illuminate\Http\Request;

/**
 * Compare the host name a CAPTCHA provider reports for a solved token with
 * the site's own host.
 *
 * reCAPTCHA and Turnstile both return the host name of the page the token
 * was solved on. When the key's own domain check is turned off at the
 * provider, or one key serves several sites, a token solved on another site
 * would otherwise be accepted here.
 *
 * Off by default (`security.external_services.captcha_verify_hostname`), so
 * a site that verifies tokens solved on another domain keeps working.
 */
trait ChecksCaptchaHostname
{
    /**
     * Whether the reported host name must be refused.
     *
     * Accepts the request's host and the host of `app.url`. When the check is
     * on, a response without a host name is refused too.
     */
    protected function hostnameMismatch(Request $request, mixed $hostname): bool
    {
        if (! (bool) config('security.external_services.captcha_verify_hostname', false)) {
            return false;
        }

        if (! is_string($hostname) || $hostname === '') {
            return true;
        }

        $allowed = array_filter([
            strtolower($request->getHost()),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
        ]);

        return ! in_array(strtolower($hostname), $allowed, true);
    }
}
