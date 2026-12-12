<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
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

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * <x-content-editor.public-url> shows the content's URL under the preview
 * button, offers the open link only while that URL answers, and renders
 * the state the script starts from.
 */
class ContentEditorPublicUrlComponentTest extends TestCase
{
    private const TEMPLATE = 'https://example.test/blog/dixlase-public-url-path';

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_visible_content_shows_its_public_url_with_an_open_link(): void
    {
        $html = $this->render(['slug' => 'hello', 'savedSlug' => 'hello', 'visible' => true]);

        $this->assertStringContainsString('x-data="contentPublicUrl"', $html);
        $this->assertStringContainsString('Public URL', $html);
        $this->assertStringContainsString('x-text="url">https://example.test/blog/hello</span>', $html);
        $this->assertStringContainsString('href="https://example.test/blog/hello"', $html);
        $this->assertStringContainsString('data-visible="1"', $html);
        $this->assertStringContainsString('Copy the URL', $html);
    }

    public function test_a_draft_shows_the_planned_url_without_a_link(): void
    {
        $html = $this->render(['slug' => 'hello', 'savedSlug' => 'hello', 'visible' => false]);

        $this->assertStringContainsString('URL when published', $html);
        $this->assertStringContainsString('x-text="url">https://example.test/blog/hello</span>', $html);
        $this->assertStringNotContainsString('href="https://example.test/blog/hello"', $html);
    }

    public function test_new_content_without_a_slug_says_one_is_made_on_save(): void
    {
        $html = $this->render([]);

        $this->assertStringContainsString('data-template="'.self::TEMPLATE.'"', $html);
        $this->assertStringContainsString('data-placeholder="dixlase-public-url-path"', $html);
        $this->assertStringContainsString('data-saved-slug=""', $html);
        $this->assertMatchesRegularExpression('/x-show="hasUrl"\s+x-cloak/', $html);
        $this->assertMatchesRegularExpression('/x-show="!hasUrl"\s*>\s*With no slug/', $html);
    }

    public function test_a_changed_slug_on_visible_content_warns_and_hides_the_link(): void
    {
        $html = $this->render(['slug' => 'renamed', 'savedSlug' => 'hello', 'visible' => true]);

        $this->assertStringContainsString('x-text="url">https://example.test/blog/renamed</span>', $html);
        $this->assertStringNotContainsString('href="https://example.test/blog/renamed"', $html);
        $this->assertMatchesRegularExpression('/x-show="changesOnSave"\s*>\s*Saving changes the URL\./', $html);
    }

    public function test_a_prefix_field_adds_its_path_before_the_slug(): void
    {
        $html = $this->render([
            'slug' => 'child',
            'savedSlug' => 'child',
            'visible' => true,
            'prefixInput' => 'parent_id',
            'prefixes' => ['3' => 'about/team'],
            'prefix' => '3',
            'savedPrefix' => '3',
        ]);

        $this->assertStringContainsString('href="https://example.test/blog/about/team/child"', $html);
        $this->assertStringContainsString('data-prefix-input="parent_id"', $html);
        $this->assertStringContainsString('data-prefixes="{&quot;3&quot;:&quot;about/team&quot;}"', $html);
        $this->assertStringContainsString('data-saved-prefix="3"', $html);
    }

    public function test_a_changed_prefix_counts_as_a_changed_url(): void
    {
        $html = $this->render([
            'slug' => 'child',
            'savedSlug' => 'child',
            'visible' => true,
            'prefixInput' => 'parent_id',
            'prefixes' => ['3' => 'about'],
            'prefix' => '',
            'savedPrefix' => '3',
        ]);

        $this->assertStringContainsString('x-text="url">https://example.test/blog/child</span>', $html);
        $this->assertStringNotContainsString('href="https://example.test/blog/child"', $html);
        $this->assertMatchesRegularExpression('/x-show="changesOnSave"\s*>\s*Saving changes the URL\./', $html);
    }

    public function test_the_slug_is_encoded_in_the_url(): void
    {
        $html = $this->render(['slug' => 'a b', 'savedSlug' => '', 'visible' => false]);

        $this->assertStringContainsString('https://example.test/blog/a%20b', $html);
    }

    public function test_japanese_labels(): void
    {
        app()->setLocale('ja');

        $html = $this->render(['slug' => 'hello', 'savedSlug' => 'hello', 'visible' => true]);

        $this->assertStringContainsString('公開先', $html);
        $this->assertStringContainsString('URL をコピー', $html);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    private function render(array $props): string
    {
        return Blade::render(
            '<x-content-editor.public-url :template="$template" :slug="$slug" :savedSlug="$savedSlug" :visible="$visible" :prefixInput="$prefixInput" :prefixes="$prefixes" :prefix="$prefix" :savedPrefix="$savedPrefix" />',
            $props + [
                'template' => self::TEMPLATE,
                'slug' => '',
                'savedSlug' => '',
                'visible' => false,
                'prefixInput' => null,
                'prefixes' => [],
                'prefix' => '',
                'savedPrefix' => '',
            ],
        );
    }
}
