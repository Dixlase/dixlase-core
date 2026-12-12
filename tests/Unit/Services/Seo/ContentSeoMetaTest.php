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
 */

namespace Tests\Unit\Services\Seo;

use App\Contracts\PluginIntegration\SeoMetaProviderInterface;
use App\DTO\PluginIntegration\SeoMetaDTO;
use App\Http\Requests\Concerns\ValidatesSeoMeta;
use App\Services\Seo\ContentSeoMeta;
use Illuminate\Foundation\Http\FormRequest;
use Tests\TestCase;

class FakeSeoMetaProvider implements SeoMetaProviderInterface
{
    /** @var array<string, SeoMetaDTO> */
    public array $stored = [];

    public function __construct(public bool $enabled = true) {}

    public function getMeta(string $pluginSlug, string $entityId): ?SeoMetaDTO
    {
        return $this->stored[$pluginSlug.':'.$entityId] ?? null;
    }

    public function saveMeta(string $pluginSlug, string $entityId, SeoMetaDTO $meta): void
    {
        $this->stored[$pluginSlug.':'.$entityId] = $meta;
    }

    public function deleteMeta(string $pluginSlug, string $entityId): void
    {
        unset($this->stored[$pluginSlug.':'.$entityId]);
    }

    public function purgeByPlugin(string $pluginSlug): int
    {
        return 0;
    }

    public function isEnabledForPlugin(string $pluginSlug): bool
    {
        return $this->enabled;
    }
}

class SeoMetaProbeRequest extends FormRequest
{
    use ValidatesSeoMeta;

    public function normalise(): void
    {
        $this->normaliseSeoMetaInput();
    }

    public function exposedRules(): array
    {
        return $this->seoMetaRules();
    }
}

/**
 * ContentSeoMeta is the one wrapper content editors use over
 * SeoMetaProviderInterface, and does nothing without an enabled provider.
 */
class ContentSeoMetaTest extends TestCase
{
    protected function tearDown(): void
    {
        app()->forgetInstance(SeoMetaProviderInterface::class);
        app()->offsetUnset(SeoMetaProviderInterface::class);

        parent::tearDown();
    }

    public function test_without_a_provider_nothing_is_shown_or_saved(): void
    {
        $seo = ContentSeoMeta::for('my-plugin');

        $this->assertFalse($seo->enabled());
        $this->assertSame(['seoMetaEnabled' => false, 'seoMeta' => null, 'seoOgpMedia' => null], $seo->formData(1));
        $seo->save(1, ['seo_meta' => ['description' => 'x']]);
        $this->assertNull($seo->description(1));
        $seo->delete(1);
    }

    public function test_a_provider_disabled_for_the_extension_hides_the_fields_but_still_deletes(): void
    {
        $provider = new FakeSeoMetaProvider(enabled: false);
        $provider->stored['my-plugin:1'] = new SeoMetaDTO('kept');
        app()->instance(SeoMetaProviderInterface::class, $provider);

        $seo = ContentSeoMeta::for('my-plugin');
        $this->assertFalse($seo->enabled());
        $seo->save(1, ['seo_meta' => ['description' => 'changed']]);
        $this->assertSame('kept', $provider->stored['my-plugin:1']->description);

        $seo->delete(1);
        $this->assertSame([], $provider->stored);
    }

    public function test_save_read_and_delete(): void
    {
        $provider = new FakeSeoMetaProvider();
        app()->instance(SeoMetaProviderInterface::class, $provider);
        $seo = ContentSeoMeta::for('my-plugin');

        $this->assertTrue($seo->formData(null)['seoMetaEnabled']);
        $this->assertNull($seo->formData(null)['seoMeta']);

        $seo->save(7, ['seo_meta' => ['description' => 'About us', 'ogp_media_id' => null]]);
        $this->assertSame('About us', $seo->description(7));
        $this->assertSame('About us', $seo->formData(7)['seoMeta']?->description);
        $this->assertNull($seo->formData(7)['seoOgpMedia']);

        $seo->save(7, ['title' => 'no seo_meta in this request']);
        $this->assertSame('About us', $seo->description(7));

        $seo->save(7, ['seo_meta' => ['description' => '']]);
        $this->assertNull($seo->description(7));

        $seo->delete(7);
        $this->assertSame([], $provider->stored);
    }

    public function test_the_request_concern_clears_an_empty_media_choice(): void
    {
        $request = SeoMetaProbeRequest::create('/', 'POST', ['seo_meta' => ['description' => 'd', 'ogp_media_id' => '0']]);
        $request->normalise();

        $this->assertSame(['description' => 'd', 'ogp_media_id' => null], $request->input('seo_meta'));
        $this->assertSame(
            ['seo_meta', 'seo_meta.description', 'seo_meta.ogp_media_id'],
            array_keys($request->exposedRules()),
        );
    }
}
