<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature\Security;

use App\Http\Middleware\CheckInstallationReady;
use App\Models\SecuritySetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The CSP middleware finds embed code in the rendered page and allows the
 * service on that response only (#1206)
 */
class CspEmbedServicesFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([CheckInstallationReady::class]);
        config(['csp.enabled' => true]);
        SecuritySetting::set('csp_mode', 'standard');

        Route::get('/__csp-embed-map', fn () => response('<html><body><iframe src="https://www.google.com/maps/embed?pb=abc"></iframe></body></html>'));
        Route::get('/__csp-embed-none', fn () => response('<html><body><p>Hello</p></body></html>'));
    }

    public function test_a_page_with_a_map_iframe_allows_google_in_frame_src(): void
    {
        $this->assertStringContainsString('https://www.google.com', $this->frameSrc('/__csp-embed-map'));
    }

    public function test_a_page_without_one_does_not(): void
    {
        $this->get('/__csp-embed-map');

        $this->assertStringNotContainsString('https://www.google.com', $this->frameSrc('/__csp-embed-none'));
    }

    private function frameSrc(string $uri): string
    {
        $response = $this->get($uri);
        $header = $response->headers->get('Content-Security-Policy')
            ?? $response->headers->get('Content-Security-Policy-Report-Only')
            ?? '';

        foreach (explode(';', $header) as $part) {
            if (str_starts_with(trim($part), 'frame-src')) {
                return trim($part);
            }
        }

        return '';
    }
}
