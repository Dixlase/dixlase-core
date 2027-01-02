<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * @api Stable API available for plugins/themes
 *
 * @experimental Outside the Plugin API freeze until a released editor has used it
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

namespace App\Services\Blocks;

use App\DTO\Blocks\BlockDocument;
use App\DTO\PluginIntegration\BlockDescriptor;

/**
 * The block document as a JSON Schema, for tools outside PHP
 *
 * It describes the form core writes, so `attrs` and `style` are objects even
 * though an empty array is read as one. Two rules cannot be expressed in it
 * and are only checked in PHP: ids are unique, and a type refused by an
 * ancestor is refused at any depth, not only directly inside it.
 */
final class BlockDocumentSchema
{
    private const UNKNOWN = 'unknownBlock';

    /**
     * @param  array<string, BlockDescriptor>  $types  Keyed by type, e.g. CoreBlockTypes::all()
     * @return array<string, mixed> Ready for json_encode()
     */
    public function build(array $types): array
    {
        $definitions = [...BlockSchema::definitions(), self::UNKNOWN => $this->describeUnknown($types)];
        foreach ($types as $type) {
            $definitions[$type->key] = $this->describe($type, $types);
        }

        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'title' => 'Dixlase block document',
            'type' => 'object',
            'properties' => [
                'version' => ['const' => BlockDocument::VERSION],
                'blocks' => ['type' => 'array', 'items' => $this->oneOfThoseAllowedIn(null, $types)],
            ],
            'required' => ['version', 'blocks'],
            '$defs' => $definitions,
        ];
    }

    /**
     * @param  array<string, BlockDescriptor>  $types
     * @return array<string, mixed>
     */
    private function describe(BlockDescriptor $type, array $types): array
    {
        $attributes = [];
        foreach ($type->configSchema as $key => $schema) {
            $attributes[$key] = array_key_exists($key, $type->defaultConfig)
                ? [...$schema, 'default' => $type->defaultConfig[$key]]
                : $schema;
        }

        $children = ['type' => 'array', 'minItems' => $type->minChildren];
        if ($type->maxChildren !== null) {
            $children['maxItems'] = $type->maxChildren;
        }
        if ($type->maxChildren !== 0) {
            $children['items'] = $this->oneOfThoseAllowedIn($type, $types);
        }

        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'string', 'pattern' => BlockDocument::ID_PATTERN],
                'type' => ['const' => $type->key],
                'version' => ['const' => $type->version],
                'attrs' => $this->closedObject($attributes),
                'style' => $this->closedObject(array_intersect_key(BlockSchema::styles(), array_flip($type->styles))),
                'children' => $children,
            ],
            'required' => ['type', ...($type->version > 1 ? ['version'] : []), ...($type->minChildren > 0 ? ['children'] : [])],
        ];
    }

    /**
     * A block of an extension that is not present is kept in a document, so it
     * is accepted. A misspelled core type is not.
     *
     * @param  array<string, BlockDescriptor>  $types
     * @return array<string, mixed>
     */
    private function describeUnknown(array $types): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'string', 'pattern' => BlockDocument::ID_PATTERN],
                'type' => [
                    'type' => 'string',
                    'pattern' => BlockDocument::TYPE_PATTERN,
                    'not' => ['anyOf' => [['pattern' => '^core\.'], ['enum' => array_keys($types)]]],
                ],
                'version' => ['type' => 'integer', 'minimum' => 1],
                'attrs' => ['type' => 'object'],
                'style' => ['type' => 'object'],
                'children' => ['type' => 'array'],
            ],
            'required' => ['type'],
        ];
    }

    /**
     * @param  BlockDescriptor|null  $parent  null for the top of the document
     * @param  array<string, BlockDescriptor>  $types
     * @return array{anyOf: list<array{'$ref': string}>}
     */
    private function oneOfThoseAllowedIn(?BlockDescriptor $parent, array $types): array
    {
        $allowed = array_keys(array_filter($types, fn (BlockDescriptor $type) => $type->isAllowedIn($parent)
            && ($parent === null || ! in_array($parent->key, $type->disallowedAncestors, true))));

        if ($parent === null || $parent->allowedChildren === null) {
            $allowed[] = self::UNKNOWN;
        }

        return ['anyOf' => array_map(fn (string $key) => ['$ref' => "#/\$defs/{$key}"], $allowed)];
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private function closedObject(array $properties): array
    {
        return ['type' => 'object', 'properties' => (object) $properties, 'additionalProperties' => false];
    }
}
