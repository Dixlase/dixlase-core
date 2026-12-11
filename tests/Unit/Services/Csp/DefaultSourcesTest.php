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

namespace Tests\Unit\Services\Csp;

use App\Captcha\CaptchaDriver;
use App\Captcha\GoogleRecaptchaV3Driver;
use App\Captcha\TurnstileCaptchaDriver;
use App\Models\SecuritySetting;
use App\Services\Csp\CspBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * The default external hosts go only where they belong (#1200)
 */
class DefaultSourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_default_site_allows_no_external_script_host(): void
    {
        $policy = $this->frontPolicy();

        $this->assertSame([], $this->externalSources($policy['script-src'] ?? []));
    }

    public function test_each_default_host_is_only_in_its_own_directives(): void
    {
        $policy = $this->frontPolicy();

        foreach (config('csp.default_sources') as $host => $targets) {
            foreach ($policy as $directive => $sources) {
                $this->assertSame(
                    in_array($directive, $targets, true),
                    in_array($host, $sources, true),
                    "{$host} in {$directive}"
                );
            }
        }
    }

    public function test_the_fonts_and_the_map_embed_stay_allowed(): void
    {
        $policy = $this->frontPolicy();

        $this->assertContains('https://fonts.googleapis.com', $policy['style-src']);
        $this->assertContains('https://fonts.gstatic.com', $policy['font-src']);
        $this->assertContains('https://www.google.com', $policy['frame-src']);
    }

    public function test_hosts_no_default_feature_needs_are_gone(): void
    {
        $all = array_merge(...array_values($this->frontPolicy()));

        foreach (['https://www.gstatic.com', 'https://maps.googleapis.com', 'https://maps.gstatic.com', 'https://challenges.cloudflare.com'] as $host) {
            $this->assertNotContains($host, $all);
        }
    }

    public function test_recaptcha_adds_its_script_hosts_while_enabled(): void
    {
        SecuritySetting::set('captcha_enabled', '1');
        $this->app->instance(CaptchaDriver::class, new GoogleRecaptchaV3Driver());

        $scripts = $this->frontPolicy()['script-src'];

        $this->assertContains('https://www.google.com', $scripts);
        $this->assertContains('https://www.gstatic.com', $scripts);
    }

    public function test_turnstile_adds_its_script_host_while_enabled(): void
    {
        SecuritySetting::set('captcha_enabled', '1');
        $this->app->instance(CaptchaDriver::class, new TurnstileCaptchaDriver());

        $this->assertContains('https://challenges.cloudflare.com', $this->frontPolicy()['script-src']);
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

    /**
     * @param  list<string>  $sources
     * @return list<string>
     */
    private function externalSources(array $sources): array
    {
        return array_values(array_filter($sources, fn (string $source) => str_starts_with($source, 'https://')));
    }
}
