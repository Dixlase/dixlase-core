<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

namespace Tests\Unit\Services\Csp;

use App\Models\SecuritySetting;
use App\Services\Csp\CspBuilder;
use App\Services\Csp\CspEmbedServices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Embed services are allowed only while switched on, and only on the
 * pages that embed them (#1206)
 */
class EmbedServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_page_that_embeds_nothing_gets_no_embed_host(): void
    {
        $all = array_merge(...array_values($this->frontPolicy()));

        foreach (['https://www.google.com', 'https://platform.twitter.com', 'https://maps.googleapis.com', 'https://www.youtube.com', 'https://www.youtube-nocookie.com'] as $host) {
            $this->assertNotContains($host, $all);
        }
    }

    public function test_a_pasted_map_iframe_allows_google_in_frame_src(): void
    {
        $this->embeds()->detectIn('<iframe src="https://www.google.com/maps/embed?pb=abc"></iframe>');

        $this->assertContains('https://www.google.com', $this->frontPolicy()['frame-src']);
    }

    public function test_the_map_iframe_is_not_allowed_when_switched_off(): void
    {
        SecuritySetting::set('csp_embed_google_maps', false);
        $this->embeds()->detectIn('<iframe src="https://www.google.com/maps/embed?pb=abc"></iframe>');

        $this->assertNotContains('https://www.google.com', $this->frontPolicy()['frame-src'] ?? []);
    }

    public function test_a_pasted_youtube_iframe_allows_youtube_in_frame_src(): void
    {
        $this->embeds()->detectIn('<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" allowfullscreen></iframe>');

        $frameSrc = $this->frontPolicy()['frame-src'];
        $this->assertContains('https://www.youtube.com', $frameSrc);
        $this->assertContains('https://www.youtube-nocookie.com', $frameSrc);
    }

    public function test_the_editor_youtube_embed_allows_youtube_in_frame_src(): void
    {
        csp_embed_service('youtube');

        $this->assertContains('https://www.youtube-nocookie.com', $this->frontPolicy()['frame-src']);
    }

    public function test_youtube_is_not_allowed_when_switched_off(): void
    {
        SecuritySetting::set('csp_embed_youtube', false);
        $this->embeds()->detectIn('<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"></iframe>');

        $frameSrc = $this->frontPolicy()['frame-src'] ?? [];
        $this->assertNotContains('https://www.youtube.com', $frameSrc);
        $this->assertNotContains('https://www.youtube-nocookie.com', $frameSrc);
    }

    public function test_youtube_is_no_longer_a_default_source(): void
    {
        $this->assertArrayNotHasKey('https://www.youtube.com', config('csp.default_sources', []));
        $this->assertSame(true, config('csp.embed_services.youtube.default'));
    }

    public function test_x_embed_code_needs_the_switch(): void
    {
        $html = '<blockquote class="twitter-tweet"></blockquote><script async src="https://platform.twitter.com/widgets.js"></script>';

        $this->embeds()->detectIn($html);
        $this->assertNotContains('https://platform.twitter.com', $this->frontPolicy()['script-src']);

        SecuritySetting::set('csp_embed_x', true);
        $policy = $this->frontPolicy();
        $this->assertContains('https://platform.twitter.com', $policy['script-src']);
        $this->assertContains('https://platform.x.com', $policy['script-src']);
        $this->assertContains('https://platform.twitter.com', $policy['frame-src']);
    }

    public function test_the_maps_javascript_api_is_allowed_on_a_page_that_loads_it(): void
    {
        SecuritySetting::set('csp_embed_google_maps_api', true);
        $this->embeds()->detectIn('<script src="https://maps.googleapis.com/maps/api/js?key=k&callback=initMap" async></script>');

        $policy = $this->frontPolicy();
        $this->assertContains('https://maps.googleapis.com', $policy['script-src']);
        $this->assertContains('https://maps.gstatic.com', $policy['img-src']);
        $this->assertContains('https://maps.googleapis.com', $policy['connect-src']);
    }

    public function test_rendering_code_can_report_an_embed(): void
    {
        SecuritySetting::set('csp_embed_x', true);

        csp_embed_service('x');

        $this->assertContains('https://platform.twitter.com', $this->frontPolicy()['script-src']);
    }

    public function test_an_unknown_service_is_ignored(): void
    {
        csp_embed_service('nope');

        $this->assertFalse($this->embeds()->isUsed('nope'));
    }

    public function test_google_fonts_apply_site_wide_and_can_be_switched_off(): void
    {
        $policy = $this->frontPolicy();
        $this->assertContains('https://fonts.googleapis.com', $policy['style-src']);
        $this->assertContains('https://fonts.gstatic.com', $policy['font-src']);

        SecuritySetting::set('csp_embed_google_fonts', false);
        $policy = $this->frontPolicy();
        $this->assertNotContains('https://fonts.googleapis.com', $policy['style-src']);
        $this->assertNotContains('https://fonts.gstatic.com', $policy['font-src']);
    }

    private function embeds(): CspEmbedServices
    {
        return app(CspEmbedServices::class);
    }

    /**
     * The front page policy as directive => sources
     *
     * @return array<string, list<string>>
     */
    private function frontPolicy(): array
    {
        $this->app->instance('request', Request::create('/'));

        $builder = app(CspBuilder::class);
        $builder->setContext('front');

        $policy = [];
        foreach (array_filter(array_map('trim', explode(';', $builder->build()))) as $part) {
            $tokens = preg_split('/\s+/', $part);
            $policy[array_shift($tokens)] = $tokens;
        }

        return $policy;
    }
}
