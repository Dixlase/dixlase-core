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

namespace Tests\Unit\View;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * <x-content-editor.preview-frame-listener> is the frame side of the live
 * preview: one nonce-bearing script that answers "ready" and applies the
 * editor's updates to the elements the frame view marks.
 */
class ContentEditorPreviewFrameListenerTest extends TestCase
{
    public function test_it_renders_one_script_with_the_csp_nonce(): void
    {
        $html = Blade::render('<x-content-editor.preview-frame-listener />');

        $this->assertSame(1, substr_count($html, '<script'));
        $this->assertMatchesRegularExpression('/<script nonce="[^"]+">/', $html);
    }

    public function test_it_answers_ready_and_handles_each_action(): void
    {
        $html = Blade::render('<x-content-editor.preview-frame-listener />');

        $this->assertStringContainsString("type: 'dixlase-preview-ready'", $html);
        $this->assertStringContainsString("data.type !== 'dixlase-preview-update'", $html);
        $this->assertStringContainsString('event.origin !== origin', $html);
        foreach (['updateContent', 'updateTitle', 'updateCustomCss'] as $action) {
            $this->assertStringContainsString("data.action === '{$action}'", $html);
        }
        $this->assertStringContainsString('[data-preview-content]', $html);
        $this->assertStringContainsString('[data-preview-title]', $html);
        $this->assertStringContainsString("new CustomEvent('dixlase-preview-update'", $html);
    }
}
