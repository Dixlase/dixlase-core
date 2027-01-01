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

namespace Tests\Unit\Support;

use App\Support\UrlRoot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Generated URLs take their host from APP_URL once the site is installed,
 * never from the request's Host header (#1541).
 */
class UrlRootTest extends TestCase
{
    private function applyFor(string $requestUrl, string $appUrl, bool $installed, array $headers = []): void
    {
        $request = Request::create($requestUrl, 'GET');
        foreach ($headers as $name => $value) {
            $request->headers->set($name, $value);
        }
        URL::setRequest($request);
        URL::forceRootUrl(null);
        URL::forceScheme(null);

        UrlRoot::apply($request, $appUrl, $installed);
    }

    public function test_installed_plain_http_site_ignores_a_foreign_host_header(): void
    {
        $this->applyFor('http://attacker.example/anything', 'http://site.example', true);

        $this->assertSame('http://site.example/password/reset/token', url('/password/reset/token'));
    }

    public function test_installed_plain_http_site_keeps_the_port_and_path_of_app_url(): void
    {
        $this->applyFor('http://attacker.example/anything', 'http://site.example:8080/cms', true);

        $this->assertSame('http://site.example:8080/cms/login', url('/login'));
    }

    public function test_installed_plain_http_site_does_not_switch_to_https(): void
    {
        $this->applyFor('http://site.example/', 'http://site.example', true);

        $this->assertSame('http://site.example/login', url('/login'));
    }

    public function test_https_app_url_forces_scheme_and_host(): void
    {
        $this->applyFor('http://attacker.example/anything', 'https://site.example', true);

        $this->assertSame('https://site.example/login', url('/login'));
    }

    public function test_forwarded_https_forces_the_scheme(): void
    {
        $this->applyFor('http://site.example/', 'http://site.example', true, ['X-Forwarded-Proto' => 'https']);

        $this->assertStringStartsWith('https://', url('/login'));
    }

    public function test_before_install_the_request_host_is_still_used(): void
    {
        // The install wizard runs before APP_URL is confirmed and prefills it
        // from the request, so the root must not be pinned yet.
        $this->applyFor('http://new-site.example/install', 'http://localhost', false);

        $this->assertSame('http://new-site.example/install', url('/install'));
    }

    public function test_empty_app_url_leaves_the_request_host(): void
    {
        $this->applyFor('http://site.example/', '', true);

        $this->assertSame('http://site.example/login', url('/login'));
    }
}
