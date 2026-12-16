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

namespace Tests\Feature\Admin\Media;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The type the media selector opens filtered to (the initialType prop of
 * x-media.selector and x-media.picker). selector.js reads it from the modal
 * on every opening.
 */
class MediaSelectorInitialTypeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string|null, 1: string}>
     */
    public static function types(): array
    {
        return [
            'images' => ['image', 'image'],
            'videos' => ['video', 'video'],
            'documents' => ['document', 'document'],
            'not given' => [null, ''],
            'unknown' => ['audio', ''],
        ];
    }

    #[DataProvider('types')]
    public function test_the_selector_carries_the_type_it_opens_on(?string $given, string $expected): void
    {
        $this->blade('<x-media.selector id="testSelector" :initialType="$type" />', ['type' => $given])
            ->assertSee('data-initial-type="'.$expected.'"', false);
    }

    #[DataProvider('types')]
    public function test_the_picker_passes_the_type_to_its_selector(?string $given, string $expected): void
    {
        // The picker pushes its selector to the modals stack.
        $html = Blade::render('<x-media.picker name="clip" :initialType="$type" /> @stack("modals")', ['type' => $given]);

        $this->assertStringContainsString('id="clip_selector"', $html);
        $this->assertStringContainsString('data-initial-type="'.$expected.'"', $html);
    }

    public function test_callers_that_pass_nothing_open_on_every_type(): void
    {
        $this->blade('<x-media.selector id="testSelector" />')
            ->assertSee('data-initial-type=""', false);
    }
}
