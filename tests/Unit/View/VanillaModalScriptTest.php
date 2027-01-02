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

namespace Tests\Unit\View;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * <x-ui-modal-vanilla /> gets its modal manager from the bundle (#1549).
 *
 * It used to push an inline <script> with no nonce, which every CSP preset
 * but development refuses, so window.modalManager never existed.
 */
class VanillaModalScriptTest extends TestCase
{
    public function test_the_component_renders_no_script_and_marks_itself_for_the_manager(): void
    {
        $html = Blade::render('<x-ui-modal-vanilla id="sampleModal" />');

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('id="sampleModal"', $html);
        $this->assertStringContainsString('data-vanilla-modal', $html);
    }

    public function test_the_shared_bundle_imports_the_modal_manager(): void
    {
        $entry = (string) file_get_contents(resource_path('src/common/js/app.js'));
        $module = (string) file_get_contents(resource_path('src/components/js/ui-modal-vanilla.js'));

        $this->assertStringContainsString("import '../../components/js/ui-modal-vanilla';", $entry);
        $this->assertStringContainsString('window.modalManager = new ModalManager();', $module);
        $this->assertStringContainsString('[data-vanilla-modal]', $module);
    }
}
