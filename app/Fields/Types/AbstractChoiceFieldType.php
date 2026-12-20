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

/**
 * What the choice field types share: the `choices` option (value => label)
 *
 * The stored and API value is a choice's value, never its label, so a label
 * can be reworded without touching stored content. A value whose choice has
 * since been removed reads as no value; staleValues() names it, so the form
 * can ask the editor to choose again.
 */
abstract class AbstractChoiceFieldType extends AbstractCoreFieldType
{
    /**
     * @return array<string, string> value => label
     */
    public function choices(FieldDefinition $field): array
    {
        $choices = $field->option('choices', []);

        if (! is_array($choices)) {
            return [];
        }

        $normalised = [];

        foreach ($choices as $value => $label) {
            $normalised[(string) $value] = is_scalar($label) ? (string) $label : (string) $value;
        }

        return $normalised;
    }

    /**
     * @return list<string>
     */
    public function choiceValues(FieldDefinition $field): array
    {
        return array_map('strval', array_keys($this->choices($field)));
    }

    /**
     * The stored values that are no longer choices of the field
     *
     * @return list<string>
     */
    public function staleValues(mixed $stored, FieldDefinition $field): array
    {
        $values = is_array($stored) ? $stored : [$stored];
        $choices = $this->choices($field);
        $stale = [];

        foreach ($values as $value) {
            if (! is_scalar($value) || (string) $value === '') {
                continue;
            }

            if (! array_key_exists((string) $value, $choices)) {
                $stale[] = (string) $value;
            }
        }

        return array_values(array_unique($stale));
    }
}
