<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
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

namespace Tests\Unit\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * <x-form-content-editor> is the one editor of the content screens. Its
 * Alpine side is the registered contentEditor component, configured by
 * data-config, and its optional parts appear only when asked for.
 */
class FormContentEditorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Rendered outside a request: no middleware shares $errors.
        view()->share('errors', new ViewErrorBag());
    }

    public function test_it_names_its_component_and_carries_the_settings(): void
    {
        $html = Blade::render('<x-form-content-editor storageType="database" editorType="markdown" content="# Hi" />');

        $this->assertStringContainsString('x-data="contentEditor"', $html);
        $config = $this->config($html);
        $this->assertSame('markdown', $config['editorType']);
        $this->assertSame('# Hi', $config['content']);
        $this->assertFalse($config['preview']);
    }

    public function test_the_text_editors_share_one_field(): void
    {
        $html = Blade::render('<x-form-content-editor contentFieldName="body" />');

        $this->assertSame(1, substr_count($html, '<textarea id="body"'));
        $this->assertStringContainsString('name="body"', $html);
    }

    public function test_the_editor_cards_share_one_row_and_follow_a_fixed_list(): void
    {
        $html = Blade::render('<x-form-content-editor :editors="[\'markdown\', \'html\']" />');

        $this->assertStringContainsString('sm:grid-flow-col sm:auto-cols-fr', $html);
        $this->assertStringContainsString('value="markdown"', $html);
        $this->assertStringContainsString('value="html"', $html);
        $this->assertStringNotContainsString('value="blade"', $html);
        $this->assertStringNotContainsString('value="gui"', $html);
    }

    public function test_preview_and_asset_tabs_appear_only_when_asked_for(): void
    {
        $plain = Blade::render('<x-form-content-editor />');
        $this->assertStringNotContainsString('x-ref="previewIframe"', $plain);
        $this->assertStringNotContainsString('name="custom_css"', $plain);

        $full = Blade::render(
            '<x-form-content-editor :preview="true" previewFrameUrl="/frame" previewUrl="/render" :assetTabs="true" customCss="h1{}" />'
        );
        $this->assertStringContainsString('x-ref="previewIframe"', $full);
        $this->assertStringContainsString('name="custom_css"', $full);
        $this->assertStringContainsString('name="custom_js"', $full);
        $this->assertSame('/frame', $this->config($full)['previewFrameUrl']);
    }

    public function test_markdown_gets_the_css_tab_only_when_asked_for(): void
    {
        $this->assertFalse($this->config(Blade::render('<x-form-content-editor :assetTabs="true" />'))['markdownCss']);

        $html = Blade::render('<x-form-content-editor editorType="markdown" :assetTabs="true" :markdownCss="true" />');
        $this->assertTrue($this->config($html)['markdownCss']);
        // The JS tab's button follows the HTML editor alone.
        $this->assertStringContainsString('x-show="showJsTabButton"', $html);
    }

    public function test_the_title_field_is_passed_to_the_preview(): void
    {
        $this->assertSame('', $this->config(Blade::render('<x-form-content-editor />'))['titleField']);

        $html = Blade::render('<x-form-content-editor :preview="true" previewFrameUrl="/frame" titleField="title" />');
        $this->assertSame('title', $this->config($html)['titleField']);
    }

    public function test_the_settings_survive_markup_in_the_content(): void
    {
        $content = '</textarea><script>alert(1)</script>"\'';

        $html = Blade::render('<x-form-content-editor :content="$content" />', ['content' => $content]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertSame($content, $this->config($html)['content']);
    }

    public function test_the_insert_image_button_targets_the_field(): void
    {
        $html = Blade::render('<x-form-content-editor contentFieldName="body" />');

        $this->assertStringContainsString('x-data="contentEditorInsertImage"', $html);
        $this->assertStringContainsString('data-target="body"', $html);
        $this->assertStringContainsString('data-selector-id="body_image_selector"', $html);
        $this->assertStringContainsString(':data-editor-type="editorType"', $html);
    }

    public function test_the_insert_image_button_can_be_left_out(): void
    {
        $html = Blade::render('<x-form-content-editor :insertImage="false" />');

        $this->assertStringNotContainsString('contentEditorInsertImage', $html);
    }

    public function test_the_insert_embed_button_shows_with_the_markdown_and_html_editors(): void
    {
        $html = Blade::render('<x-form-content-editor contentFieldName="body" />');

        $this->assertStringContainsString('x-data="contentEditorInsertEmbed"', $html);
        $this->assertStringContainsString('x-show="acceptsEmbeds"', $html);
        $this->assertStringContainsString('data-modal-id="body_embed_modal"', $html);
    }

    public function test_the_insert_embed_modal_asks_for_the_service_and_the_url(): void
    {
        // The modal goes to the layout's modals stack, outside the form.
        $html = Blade::render("<x-form-content-editor contentFieldName=\"body\" />@stack('modals')");

        $this->assertStringContainsString('id="body_embed_modal"', $html);
        $this->assertStringContainsString('x-data="contentEditorEmbedForm"', $html);
        $this->assertStringContainsString('id="body_embed_modal_url"', $html);
        $this->assertStringContainsString('x-model="service"', $html);
    }

    public function test_the_insert_embed_button_can_be_left_out(): void
    {
        $html = Blade::render('<x-form-content-editor :insertEmbed="false" />');

        $this->assertStringNotContainsString('contentEditorInsertEmbed', $html);
    }

    public function test_the_insert_link_button_shows_with_the_markdown_and_html_editors(): void
    {
        $html = Blade::render('<x-form-content-editor contentFieldName="body" />');

        $this->assertStringContainsString('x-data="contentEditorInsertLink"', $html);
        $this->assertStringContainsString('x-show="acceptsLinks"', $html);
        $this->assertStringContainsString('data-target="body"', $html);
        $this->assertStringContainsString('data-modal-id="body_link_modal"', $html);
    }

    public function test_the_insert_link_modal_asks_for_the_url_the_text_and_the_window(): void
    {
        $html = Blade::render("<x-form-content-editor contentFieldName=\"body\" />@stack('modals')");

        $this->assertStringContainsString('id="body_link_modal"', $html);
        $this->assertStringContainsString('x-data="contentEditorLinkForm"', $html);
        $this->assertStringContainsString('id="body_link_modal_url"', $html);
        $this->assertStringContainsString('id="body_link_modal_text"', $html);
        $this->assertStringContainsString('id="body_link_modal_new_window"', $html);
        $this->assertStringContainsString(e(__('components/content-editor.link.url_invalid')), $html);
    }

    public function test_the_insert_link_button_can_be_left_out(): void
    {
        $html = Blade::render('<x-form-content-editor :insertLink="false" />');

        $this->assertStringNotContainsString('contentEditorInsertLink', $html);
    }

    /**
     * @return array<string, mixed>
     */
    private function config(string $html): array
    {
        $this->assertSame(1, preg_match('/data-config="([^"]*)"/', $html, $match));

        return json_decode(html_entity_decode($match[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);
    }
}
