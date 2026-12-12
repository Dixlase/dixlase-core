<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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
declare(strict_types=1);

namespace App\Services\Seo;

use App\Contracts\PluginIntegration\SeoMetaProviderInterface;
use App\Contracts\Repositories\MediaRepositoryInterface;
use App\DTO\PluginIntegration\SeoMetaDTO;

/**
 * SEO meta of one extension's content records, for its editor
 *
 * A content editor that lets an editor set the description and OGP image
 * talks to SeoMetaProviderInterface through this, rather than through a
 * wrapper of its own. Every method is a no-op (or returns null / an
 * empty form) while no provider is bound or the provider has SEO meta
 * switched off for the extension.
 *
 * ```php
 * $seo = ContentSeoMeta::for('my-plugin');
 * $view += $seo->formData($post->exists ? $post->id : null);
 * $seo->save($post->id, $request->validated());
 * $seo->delete($post->id);
 * ```
 *
 * The request side (normalising and validating `seo_meta`) is
 * App\Http\Requests\Concerns\ValidatesSeoMeta.
 */
final class ContentSeoMeta
{
    public function __construct(private readonly string $extensionSlug) {}

    public static function for(string $extensionSlug): self
    {
        return new self($extensionSlug);
    }

    /**
     * Whether the editor should show the SEO fields
     */
    public function enabled(): bool
    {
        return $this->provider() !== null;
    }

    /**
     * What the editor's SEO section needs, under the names the official
     * editors use: seoMetaEnabled, seoMeta and seoOgpMedia
     *
     * @param  int|string|null  $entityId  null for a record not saved yet
     * @return array{seoMetaEnabled: bool, seoMeta: SeoMetaDTO|null, seoOgpMedia: mixed}
     */
    public function formData(int|string|null $entityId): array
    {
        $provider = $this->provider();
        $meta = $provider !== null && $entityId !== null
            ? $provider->getMeta($this->extensionSlug, (string) $entityId)
            : null;

        return [
            'seoMetaEnabled' => $provider !== null,
            'seoMeta' => $meta,
            'seoOgpMedia' => $meta?->ogpMediaId !== null
                ? app(MediaRepositoryInterface::class)->find($meta->ogpMediaId)
                : null,
        ];
    }

    /**
     * Save the `seo_meta` part of a validated request
     *
     * A request without `seo_meta` (the fields were not shown) leaves the
     * stored meta alone.
     *
     * @param  array<string, mixed>  $validated
     */
    public function save(int|string $entityId, array $validated): void
    {
        $provider = $this->provider();
        if ($provider === null || ! array_key_exists('seo_meta', $validated)) {
            return;
        }

        $input = (array) ($validated['seo_meta'] ?? []);
        $provider->saveMeta($this->extensionSlug, (string) $entityId, new SeoMetaDTO(
            description: filled($input['description'] ?? null) ? (string) $input['description'] : null,
            ogpMediaId: filled($input['ogp_media_id'] ?? null) ? (int) $input['ogp_media_id'] : null,
        ));
    }

    /**
     * The record's description, or null when none is set
     */
    public function description(int|string $entityId): ?string
    {
        $description = $this->provider()?->getMeta($this->extensionSlug, (string) $entityId)?->description;

        return filled($description) ? $description : null;
    }

    /**
     * Delete the record's meta
     *
     * Runs whenever a provider is bound, even with SEO meta switched off
     * for the extension, so a record deleted meanwhile leaves nothing
     * behind.
     */
    public function delete(int|string $entityId): void
    {
        if (app()->bound(SeoMetaProviderInterface::class)) {
            app(SeoMetaProviderInterface::class)->deleteMeta($this->extensionSlug, (string) $entityId);
        }
    }

    private function provider(): ?SeoMetaProviderInterface
    {
        if (! app()->bound(SeoMetaProviderInterface::class)) {
            return null;
        }

        $provider = app(SeoMetaProviderInterface::class);

        return $provider->isEnabledForPlugin($this->extensionSlug) ? $provider : null;
    }
}
