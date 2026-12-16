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

namespace App\Fields\Types;

use App\Contracts\Repositories\MediaRepositoryInterface;
use App\DTO\Fields\FieldDefinition;
use Closure;

/**
 * One media item of one kind, chosen from the media library
 *
 * The key is the kind, as MediaDTO::kind() and the media selector's type
 * filter name it. The stored value and the PHP value are the item's ID; the
 * API value is MediaDTO::toArray(), or null once the item is deleted.
 *
 * The selector only opens filtered to the kind, and the filter can be
 * changed there, so rules() is what keeps another kind out.
 */
abstract class AbstractMediaFieldType extends AbstractCoreFieldType
{
    public function __construct(
        private readonly MediaRepositoryInterface $media,
    ) {}

    public function view(): string
    {
        return 'fields.media';
    }

    public function rules(FieldDefinition $field): array
    {
        return [
            'bail',
            'integer',
            function (string $attribute, mixed $value, Closure $fail): void {
                $media = $this->media->findDto((int) $value);

                if ($media === null) {
                    $fail(__('components/form-field.media.not_found'));
                } elseif ($media->kind() !== $this->key()) {
                    $fail(__('components/form-field.media.wrong_kind.'.$this->key()));
                }
            },
        ];
    }

    public function fromInput(mixed $input, FieldDefinition $field): mixed
    {
        return (int) $input;
    }

    public function fromStorage(mixed $stored, FieldDefinition $field): mixed
    {
        return is_numeric($stored) && (int) $stored > 0 ? (int) $stored : null;
    }

    public function toApi(mixed $value, FieldDefinition $field): mixed
    {
        return is_int($value) ? $this->media->findDto($value)?->toArray() : null;
    }
}
