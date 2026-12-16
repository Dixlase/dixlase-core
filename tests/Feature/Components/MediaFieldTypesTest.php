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

namespace Tests\Feature\Components;

use App\DTO\Fields\FieldDefinition;
use App\Models\Media;
use App\Services\Fields\FieldTypeRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The image, video and document field types: one item of the media library
 * each (#1251).
 */
class MediaFieldTypesTest extends TestCase
{
    use RefreshDatabase;

    private const MIMES = [
        'image' => 'image/jpeg',
        'video' => 'video/mp4',
        'document' => 'application/pdf',
        'other' => 'application/zip',
    ];

    private FieldTypeRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registry = app(FieldTypeRegistry::class);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function kinds(): array
    {
        return ['image' => ['image'], 'video' => ['video'], 'document' => ['document']];
    }

    #[DataProvider('kinds')]
    public function test_only_an_existing_item_of_the_kind_is_accepted(string $kind): void
    {
        $field = new FieldDefinition('file', $kind, 'File');

        foreach (self::MIMES as $name => $mime) {
            $this->assertSame($name === $kind, $this->passes($field, (string) $this->media($mime)->id), $name);
        }

        $this->assertFalse($this->passes($field, '999999'));
        $this->assertFalse($this->passes($field, 'photo.jpg'));
        $this->assertFalse($this->passes($field, ['1']));
        $this->assertTrue($this->passes($field, null));
        $this->assertFalse($this->passes(new FieldDefinition('file', $kind, 'File', required: true), ''));
    }

    #[DataProvider('kinds')]
    public function test_the_id_is_stored_and_the_api_gets_the_media_reference(string $kind): void
    {
        $field = new FieldDefinition('file', $kind, 'File');
        $media = $this->media(self::MIMES[$kind]);

        $stored = $this->registry->storeInput([$field], ['file' => (string) $media->id]);
        $this->assertSame(['file' => $media->id], $stored);

        $api = $this->registry->apiValues([$field], $stored)['file'];
        $this->assertSame($media->id, $api['id']);
        $this->assertSame($media->publicUrl(), $api['url']);
        $this->assertSame(self::MIMES[$kind], $api['mime']);

        $media->delete();
        $this->assertSame(['file' => null], $this->registry->apiValues([$field], $stored));
    }

    #[DataProvider('kinds')]
    public function test_the_form_draws_a_picker_that_opens_on_the_kind(string $kind): void
    {
        $media = $this->media(self::MIMES[$kind]);
        $html = $this->draw(new FieldDefinition('file', $kind, 'My file', help: 'Pick one'), $media->id);

        $this->assertStringContainsString('name="fields[file]" value="'.$media->id.'"', $html);
        $this->assertStringContainsString('data-initial-type="'.$kind.'"', $html);
        // The label and the help text belong to the button that opens the selector
        $this->assertStringContainsString('for="field-fields-file"', $html);
        $this->assertStringContainsString('id="field-fields-file"', $html);
        $this->assertStringContainsString('aria-describedby="field-fields-file-help"', $html);
    }

    public function test_the_picker_is_empty_once_the_item_is_deleted(): void
    {
        $media = $this->media('image/jpeg');
        $id = $media->id;
        $media->delete();

        $this->assertStringContainsString(
            'name="fields[file]" value=""',
            $this->draw(new FieldDefinition('file', 'image', 'File'), $id),
        );
    }

    public function test_a_stored_value_that_is_not_an_id_reads_as_null(): void
    {
        $field = new FieldDefinition('file', 'image', 'File');

        foreach (['https://example.com/a.jpg', ['id' => 1], 0, true] as $stored) {
            $this->assertNull($this->registry->get('image')->fromStorage($stored, $field));
        }
    }

    private function media(string $mime): Media
    {
        return Media::factory()->create(['type' => $mime]);
    }

    private function passes(FieldDefinition $field, mixed $input): bool
    {
        return Validator::make(['v' => $input], ['v' => $this->registry->rules($field)])->passes();
    }

    private function draw(FieldDefinition $field, mixed $value): string
    {
        $this->withViewErrors([]);

        // The picker pushes its selector to the modals stack.
        return Blade::render(
            '<x-form-field :field="$field" :value="$value" /> @stack("modals")',
            ['field' => $field, 'value' => $value],
        );
    }
}
