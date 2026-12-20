<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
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

namespace Tests\Feature\Components;

use App\DTO\Fields\FieldDefinition;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * <x-form-field> draws each core field type's input (#1105).
 */
class FormFieldComponentTest extends TestCase
{
    private function render(FieldDefinition $field, mixed $value = null, ?MessageBag $errors = null): string
    {
        $bag = new ViewErrorBag();
        if ($errors) {
            $bag->put('default', $errors);
        }
        view()->share('errors', $bag);

        return Blade::render('<x-form-field :field="$field" :value="$value" />', [
            'field' => $field,
            'value' => $value,
        ]);
    }

    public function test_each_core_type_draws_its_input_under_the_label(): void
    {
        $cases = [
            ['text', [], 'Hello', 'type="text"'],
            ['textarea', [], 'Hello', '<textarea'],
            ['number', ['min' => 1], 3, 'type="number"'],
            ['toggle', [], true, 'type="checkbox"'],
            ['select', ['choices' => ['s' => 'Small']], 's', '<select'],
            ['radio', ['choices' => ['s' => 'Small']], 's', 'type="radio"'],
            ['date', [], '2026-11-22', 'type="date"'],
            ['datetime', [], '2026-11-22T00:30:00+00:00', 'type="datetime-local"'],
            ['url', [], 'https://example.com', 'type="url"'],
        ];

        foreach ($cases as [$type, $options, $value, $marker]) {
            $html = $this->render(new FieldDefinition('the_field', $type, 'The label', $options), $value);

            $this->assertStringContainsString('The label', $html, $type);
            $this->assertStringContainsString($marker, $html, $type);
            $this->assertStringContainsString('name="fields[the_field]"', $html, $type);
        }
    }

    public function test_it_shows_the_value_help_and_errors(): void
    {
        $html = $this->render(
            new FieldDefinition('title', 'text', 'Title', help: 'Shown <b>escaped</b>'),
            'Hello',
            new MessageBag(['fields.title' => ['The title is too long.']]),
        );

        $this->assertStringContainsString('value="Hello"', $html);
        $this->assertStringContainsString('Shown &lt;b&gt;escaped&lt;/b&gt;', $html);
        $this->assertStringContainsString('The title is too long.', $html);
        $this->assertStringContainsString('aria-describedby="field-fields-title-help"', $html);
    }

    public function test_an_optional_select_offers_no_choice(): void
    {
        $html = $this->render(new FieldDefinition('size', 'select', 'Size', ['choices' => ['s' => 'Small']]));

        $this->assertStringContainsString('value=""', $html);
    }

    public function test_a_required_select_starts_on_an_empty_option(): void
    {
        $html = $this->render(new FieldDefinition('size', 'select', 'Size', ['choices' => ['s' => 'Small', 'l' => 'Large']], required: true));

        $this->assertMatchesRegularExpression('/<option value=""\s*selected/', $html);
        $this->assertStringContainsString('required', $html);
        $this->assertDoesNotMatchRegularExpression('/value="s"\s*selected/', $html);
    }

    public function test_radio_buttons_start_with_none_checked(): void
    {
        $required = $this->render(new FieldDefinition('size', 'radio', 'Size', ['choices' => ['s' => 'Small', 'l' => 'Large']], required: true));

        $this->assertSame(2, substr_count($required, 'type="radio"'));
        $this->assertStringNotContainsString('checked', $required);
        $this->assertStringContainsString('id="field-fields-size"', $required);

        // An optional one can be taken back with "None".
        $optional = $this->render(new FieldDefinition('size', 'radio', 'Size', ['choices' => ['s' => 'Small']]), 's');

        $this->assertSame(2, substr_count($optional, 'type="radio"'));
        $this->assertStringContainsString(__('components/form-field.radio_none'), $optional);
        $this->assertMatchesRegularExpression('/value="s"[^>]*checked/', $optional);
    }

    public function test_checkboxes_send_a_list_and_check_the_chosen(): void
    {
        $html = $this->render(new FieldDefinition('tags', 'checkboxes', 'Tags', ['choices' => ['a' => 'A', 'b' => 'B']]), ['b']);

        $this->assertSame(2, substr_count($html, 'name="fields[tags][]"'));
        $this->assertMatchesRegularExpression('/value="b"[^>]*checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="a"[^>]*checked/', $html);
    }

    public function test_a_stored_value_that_is_no_longer_a_choice_is_reported(): void
    {
        view()->share('errors', new ViewErrorBag());
        $field = new FieldDefinition('size', 'select', 'Size', ['choices' => ['s' => 'Small']]);

        $html = Blade::render('<x-form-field :field="$field" :value="null" stored="gone" />', ['field' => $field]);
        $this->assertStringContainsString(e(__('components/form-field.stale_choice', ['value' => 'gone'])), $html);

        $html = Blade::render('<x-form-field :field="$field" value="s" stored="s" />', ['field' => $field]);
        $this->assertStringNotContainsString('fa-triangle-exclamation', $html);
    }

    public function test_an_unknown_type_draws_nothing(): void
    {
        $this->assertSame('', trim($this->render(new FieldDefinition('x', 'gone.type', 'X'))));
    }
}
