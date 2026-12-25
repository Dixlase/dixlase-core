<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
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

namespace Tests\Feature\Admin;

use App\Enums\ContentEditorType;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * <x-content-editor.type-icon> shows the editor a record is written in as
 * the enum's icon, with its label as the tooltip and screen-reader text.
 */
class ContentEditorTypeIconComponentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_every_editor_type_renders_its_icon_and_label(): void
    {
        foreach (ContentEditorType::cases() as $case) {
            $html = $this->render(['type' => $case]);
            $label = e(__($case->translationKey()));

            $this->assertStringContainsString('data-editor-type="'.$case->slug().'"', $html);
            $this->assertStringContainsString('class="'.$case->iconClass().' shrink-0"', $html);
            $this->assertStringContainsString('title="'.$label.'"', $html);
            $this->assertStringContainsString('<span class="sr-only">'.$label.'</span>', $html);
        }
    }

    public function test_the_icon_takes_the_colour_of_the_surrounding_text(): void
    {
        foreach (ContentEditorType::cases() as $case) {
            $html = $this->render(['type' => $case]);

            $this->assertStringNotContainsString('style=', $html);
            $this->assertStringNotContainsString($case->iconColor(), $html);
            $this->assertDoesNotMatchRegularExpression('/\\btext-(gray|slate|red|blue|green|orange|purple)-\\d+/', $html);
        }
    }

    public function test_a_slug_is_accepted(): void
    {
        $html = $this->render(['type' => 'markdown']);

        $this->assertStringContainsString('data-editor-type="markdown"', $html);
        $this->assertStringContainsString('fab fa-markdown', $html);
    }

    public function test_null_or_an_unknown_slug_renders_nothing(): void
    {
        $this->assertSame('', trim($this->render(['type' => null])));
        $this->assertSame('', trim($this->render(['type' => 'no-such-editor'])));
    }

    public function test_show_label_prints_the_label_next_to_the_icon(): void
    {
        $html = $this->render(['type' => ContentEditorType::HTML, 'showLabel' => true]);

        $this->assertStringContainsString('<span>HTML</span>', $html);
        $this->assertStringNotContainsString('sr-only', $html);
    }

    public function test_extra_classes_are_merged(): void
    {
        $html = Blade::render('<x-content-editor.type-icon :type="$type" class="mr-1" />', ['type' => ContentEditorType::BLADE]);

        $this->assertMatchesRegularExpression('/<span class="[^"]*inline-flex[^"]*mr-1/', $html);
    }

    public function test_japanese_label(): void
    {
        app()->setLocale('ja');

        $html = $this->render(['type' => ContentEditorType::GUI]);

        $this->assertStringContainsString('title="'.e(__('common.content_editor.gui')).'"', $html);
        $this->assertStringNotContainsString('title="GUI Editor"', $html);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    private function render(array $props): string
    {
        return Blade::render(
            '<x-content-editor.type-icon :type="$type" :showLabel="$showLabel" />',
            $props + ['type' => null, 'showLabel' => false],
        );
    }
}
