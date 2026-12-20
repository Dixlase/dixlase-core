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

namespace App\Fields\Types;

use App\DTO\Fields\FieldDefinition;
use Illuminate\Validation\Rule;

/**
 * Any number of values out of the `choices` option, picked from checkboxes
 *
 * The value is a list of choice values in the order of the choices. Nothing
 * checked is stored as null, as an empty input is for every type, and
 * `required` means at least one. A stored value whose choice has been
 * removed is dropped when it is read.
 */
class CheckboxesFieldType extends AbstractChoiceFieldType
{
    public function key(): string
    {
        return 'checkboxes';
    }

    public function rules(FieldDefinition $field): array
    {
        // With `array` in the rules, `in` checks every element.
        return ['array', Rule::in($this->choiceValues($field))];
    }

    public function fromInput(mixed $input, FieldDefinition $field): mixed
    {
        return $this->inChoiceOrder(is_array($input) ? $input : [$input], $field);
    }

    public function fromStorage(mixed $stored, FieldDefinition $field): mixed
    {
        return is_array($stored) ? $this->inChoiceOrder($stored, $field) : null;
    }

    /**
     * The known values among the given ones, once each, in choice order;
     * null when none is left
     *
     * @param  array<array-key, mixed>  $values
     * @return list<string>|null
     */
    private function inChoiceOrder(array $values, FieldDefinition $field): ?array
    {
        $given = [];

        foreach ($values as $value) {
            if (is_scalar($value)) {
                $given[(string) $value] = true;
            }
        }

        $chosen = array_values(array_filter(
            $this->choiceValues($field),
            static fn (string $value): bool => isset($given[$value]),
        ));

        return $chosen === [] ? null : $chosen;
    }
}
