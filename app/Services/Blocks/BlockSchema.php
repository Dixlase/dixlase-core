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

namespace App\Services\Blocks;

use InvalidArgumentException;
use stdClass;

/**
 * The value shapes blocks share, and a check against them
 *
 * They are written as JSON Schema, and both the validator and the exported
 * schema read them, so PHP and an outside tool judge a document by the same
 * rules. Only the keywords listed in KEYWORDS are understood. Any other is
 * refused rather than skipped, so a rule is never silently not applied.
 *
 * @internal
 */
final class BlockSchema
{
    /** Keywords check() applies. */
    public const KEYWORDS = [
        '$ref', 'type', 'enum', 'const', 'anyOf', 'pattern', 'minLength', 'maxLength', 'minimum', 'maximum',
        'items', 'minItems', 'maxItems', 'uniqueItems', 'contains', 'minContains', 'maxContains',
        'properties', 'required', 'additionalProperties',
    ];

    /** Keywords that describe a value without restricting it. */
    public const ANNOTATIONS = ['title', 'description', 'default', 'examples', 'format'];

    /**
     * An empty URL means "not set yet". Anything else starts with a scheme
     * that cannot run a script, or is relative to the site or the page.
     * Written without flags, which JSON Schema has no place for.
     */
    private const URL = '^(?:(?:[Hh][Tt][Tt][Pp][Ss]?://|[Mm][Aa][Ii][Ll][Tt][Oo]:|[Tt][Ee][Ll]:|[/#?])[^\x00-\x20]*)?$';

    private const LENGTH = '^[0-9]{1,4}(?:\.[0-9]{1,3})?(?:px|rem|em|%)$';

    /**
     * Shapes a block's `configSchema` may point at with `$ref`.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        $mark = fn (string $type, array $properties = []) => [
            'type' => 'object',
            'properties' => ['type' => ['const' => $type], ...$properties],
            'required' => ['type', ...array_keys($properties)],
            'additionalProperties' => false,
        ];
        $link = $mark('link', ['href' => ['$ref' => '#/$defs/url', 'minLength' => 1]]);

        return [
            'url' => ['type' => 'string', 'pattern' => self::URL],
            'text' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'text' => ['type' => 'string'],
                        'marks' => [
                            'type' => 'array',
                            'items' => ['anyOf' => [$mark('bold'), $mark('italic'), $link]],
                            'uniqueItems' => true,
                            'contains' => $link,
                            'minContains' => 0,
                            'maxContains' => 1,
                        ],
                    ],
                    'required' => ['text'],
                    'additionalProperties' => false,
                ],
            ],
            'listItems' => [
                'type' => 'array',
                'minItems' => 1,
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'text' => ['$ref' => '#/$defs/text'],
                        'list' => [
                            'type' => 'object',
                            'properties' => [
                                'ordered' => ['type' => 'boolean'],
                                'items' => ['$ref' => '#/$defs/listItems'],
                            ],
                            'required' => ['items'],
                            'additionalProperties' => false,
                        ],
                    ],
                    'required' => ['text'],
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    /**
     * The style properties a block type may take. Values are names a theme
     * gives a meaning to; spacing also takes a length.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function styles(): array
    {
        $spacing = ['anyOf' => [
            ['enum' => ['none', 'sm', 'md', 'lg']],
            ['type' => 'string', 'pattern' => self::LENGTH],
        ]];

        return [
            'align' => ['enum' => ['start', 'center', 'end']],
            'color' => ['enum' => ['default', 'muted', 'primary', 'inverse']],
            'background' => ['enum' => ['none', 'subtle', 'primary']],
            'spacing' => [
                'type' => 'object',
                'properties' => ['top' => $spacing, 'bottom' => $spacing],
                'additionalProperties' => false,
            ],
        ];
    }

    /**
     * Checks a value as json_decode() or BlockDocument returns it.
     *
     * @param  array<string, mixed>  $schema
     * @return string|null Where the first problem is, relative to the value ('' for the value itself); null when it is valid
     *
     * @throws InvalidArgumentException when the schema uses a keyword that is not supported
     */
    public static function check(mixed $value, array $schema): ?string
    {
        foreach (array_keys($schema) as $keyword) {
            if (! in_array($keyword, self::KEYWORDS, true) && ! in_array($keyword, self::ANNOTATIONS, true)) {
                throw new InvalidArgumentException("The block schema keyword \"{$keyword}\" is not supported.");
            }
        }

        if (isset($schema['$ref'])) {
            $problem = self::check($value, self::resolve($schema['$ref']));
            if ($problem !== null) {
                return $problem;
            }
        }

        if (isset($schema['anyOf'])) {
            $matches = array_filter($schema['anyOf'], fn (array $option) => self::check($value, $option) === null);
            if ($matches === []) {
                return '';
            }
        }

        if (! self::checkScalar($value, $schema)) {
            return '';
        }

        // `[]` is both, so the schema decides which one it is.
        if (self::isObject($value) && ($value !== [] || ($schema['type'] ?? null) === 'object')) {
            return self::checkObject((array) $value, $schema);
        }

        return self::isList($value) ? self::checkList($value, $schema) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function resolve(string $ref): array
    {
        return self::definitions()[str_replace('#/$defs/', '', $ref)]
            ?? throw new InvalidArgumentException("The block schema reference \"{$ref}\" does not exist.");
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private static function checkScalar(mixed $value, array $schema): bool
    {
        if (isset($schema['type']) && ! self::hasType($value, $schema['type'])) {
            return false;
        }

        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return false;
        }

        if (array_key_exists('const', $schema) && $value !== $schema['const']) {
            return false;
        }

        if (is_string($value)) {
            return mb_strlen($value) >= ($schema['minLength'] ?? 0)
                && mb_strlen($value) <= ($schema['maxLength'] ?? PHP_INT_MAX)
                && (! isset($schema['pattern']) || preg_match('~'.str_replace('~', '\~', $schema['pattern']).'~Du', $value) === 1);
        }

        if (is_int($value) || is_float($value)) {
            return $value >= ($schema['minimum'] ?? -INF) && $value <= ($schema['maximum'] ?? INF);
        }

        return true;
    }

    private static function hasType(mixed $value, string $type): bool
    {
        return match ($type) {
            'string' => is_string($value),
            'boolean' => is_bool($value),
            'integer' => is_int($value),
            'number' => is_int($value) || is_float($value),
            'array' => self::isList($value),
            'object' => self::isObject($value),
            default => throw new InvalidArgumentException("The block schema type \"{$type}\" is not supported."),
        };
    }

    /**
     * @param  list<mixed>  $value
     * @param  array<string, mixed>  $schema
     */
    private static function checkList(array $value, array $schema): ?string
    {
        if (count($value) < ($schema['minItems'] ?? 0) || count($value) > ($schema['maxItems'] ?? PHP_INT_MAX)) {
            return '';
        }

        if (($schema['uniqueItems'] ?? false) && count(array_unique(array_map(json_encode(...), $value))) !== count($value)) {
            return '';
        }

        if (isset($schema['contains'])) {
            $count = count(array_filter($value, fn (mixed $item) => self::check($item, $schema['contains']) === null));
            if ($count < ($schema['minContains'] ?? 1) || $count > ($schema['maxContains'] ?? PHP_INT_MAX)) {
                return '';
            }
        }

        foreach (isset($schema['items']) ? $value : [] as $index => $item) {
            $problem = self::check($item, $schema['items']);
            if ($problem !== null) {
                return ".{$index}{$problem}";
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $value
     * @param  array<string, mixed>  $schema
     */
    private static function checkObject(array $value, array $schema): ?string
    {
        foreach ($schema['required'] ?? [] as $key) {
            if (! array_key_exists($key, $value)) {
                return ".{$key}";
            }
        }

        foreach ($value as $key => $item) {
            if (! isset($schema['properties'][$key])) {
                if (($schema['additionalProperties'] ?? true) === false) {
                    return ".{$key}";
                }

                continue;
            }

            $problem = self::check($item, $schema['properties'][$key]);
            if ($problem !== null) {
                return ".{$key}{$problem}";
            }
        }

        return null;
    }

    /**
     * An empty array is an empty list here. Where an object is expected it
     * also counts as an empty object, as in BlockDocument.
     */
    private static function isList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value);
    }

    private static function isObject(mixed $value): bool
    {
        return $value instanceof stdClass || (is_array($value) && ($value === [] || ! array_is_list($value)));
    }
}
