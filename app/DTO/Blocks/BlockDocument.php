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

namespace App\DTO\Blocks;

use App\Exceptions\InvalidBlockDocumentException;
use Illuminate\Support\Str;
use JsonException;
use JsonSerializable;
use stdClass;

/**
 * Block document: the format GUI editor content is stored in
 *
 * Reading checks the envelope and nothing else, so a document survives being
 * read and written even when it holds blocks whose extension is gone. Two
 * things are repaired on the way in: an id that is missing, malformed or
 * already taken is replaced, and keys with a default may be left out.
 *
 * The format is described in docs/development/api-reference/block-document.md.
 *
 * @see \App\Services\Blocks\BlockDocumentValidator
 */
final readonly class BlockDocument implements JsonSerializable
{
    /**
     * Version of the envelope. A block type has a version of its own.
     */
    public const VERSION = 1;

    /**
     * How many blocks deep a document may go, so that reading and rendering
     * one cannot exhaust the stack.
     */
    public const MAX_DEPTH = 10;

    /**
     * What an id looks like. It has to be usable as an HTML id.
     */
    public const ID_PATTERN = '^[A-Za-z][A-Za-z0-9_-]{0,63}$';

    /**
     * What a type looks like: '<plugin-slug>.<block-name>'.
     */
    public const TYPE_PATTERN = '^[a-z0-9]+(?:[-_][a-z0-9]+)*\.[a-z0-9]+(?:[-_][a-z0-9]+)*$';

    private const JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    /**
     * @param  list<Block>  $blocks
     * @param  array<string, mixed>  $extra  Keys the format does not define, kept for the next save
     */
    public function __construct(
        public array $blocks = [],
        public array $extra = [],
    ) {}

    /**
     * @throws InvalidBlockDocumentException when the text is not a block document
     */
    public static function fromJson(string $json): self
    {
        try {
            // Objects, not arrays: decoding to arrays would turn `{}` into
            // `[]` inside a block that has to be written back unchanged.
            $data = self::simplify(json_decode($json, false, 512, JSON_THROW_ON_ERROR));
        } catch (JsonException $e) {
            throw new InvalidBlockDocumentException('The block document is not valid JSON: '.$e->getMessage(), previous: $e);
        }

        if (! is_array($data)) {
            throw new InvalidBlockDocumentException('The block document is not an object with a version and blocks.');
        }

        return self::fromArray($data);
    }

    /**
     * @param  array<array-key, mixed>  $data
     *
     * @throws InvalidBlockDocumentException when the array is not a block document
     */
    public static function fromArray(array $data): self
    {
        $version = $data['version'] ?? null;
        if ($version !== self::VERSION) {
            throw new InvalidBlockDocumentException('The block document version is not supported; expected '.self::VERSION.'.');
        }

        if (! array_key_exists('blocks', $data)) {
            throw new InvalidBlockDocumentException('The block document has no "blocks".');
        }

        $ids = [];

        return new self(
            self::readBlocks($data['blocks'], 'blocks', 1, $ids),
            array_diff_key($data, ['version' => true, 'blocks' => true]),
        );
    }

    /**
     * An id for a new block.
     */
    public static function newId(): string
    {
        return 'b_'.strtolower(Str::random(10));
    }

    /**
     * @throws JsonException when a value cannot be written as JSON
     */
    public function toJson(): string
    {
        return json_encode($this, self::JSON_FLAGS);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['version' => self::VERSION, 'blocks' => $this->blocks, ...$this->extra];
    }

    /**
     * @param  array<string, true>  $ids  The ids seen so far, in document order
     * @return list<Block>
     */
    private static function readBlocks(mixed $blocks, string $path, int $depth, array &$ids): array
    {
        if (! is_array($blocks) || ! array_is_list($blocks)) {
            throw new InvalidBlockDocumentException("\"{$path}\" is not a list of blocks.");
        }

        if ($blocks !== [] && $depth > self::MAX_DEPTH) {
            throw new InvalidBlockDocumentException('The block document is nested more than '.self::MAX_DEPTH.' levels deep.');
        }

        $result = [];
        foreach ($blocks as $index => $block) {
            $result[] = self::readBlock($block, "{$path}.{$index}", $depth, $ids);
        }

        return $result;
    }

    /**
     * @param  array<string, true>  $ids
     */
    private static function readBlock(mixed $block, string $path, int $depth, array &$ids): Block
    {
        $type = is_array($block) ? ($block['type'] ?? null) : null;
        if (! is_string($type) || preg_match('/'.self::TYPE_PATTERN.'/D', $type) !== 1) {
            throw new InvalidBlockDocumentException("\"{$path}\" has no valid block type.");
        }

        $version = $block['version'] ?? 1;
        if (! is_int($version) || $version < 1) {
            throw new InvalidBlockDocumentException("\"{$path}.version\" is not a positive integer.");
        }

        $id = $block['id'] ?? null;
        if (! is_string($id) || preg_match('/'.self::ID_PATTERN.'/D', $id) !== 1 || isset($ids[$id])) {
            $id = self::newId();
        }
        $ids[$id] = true;

        return new Block(
            $id,
            $type,
            $version,
            self::readObject($block['attrs'] ?? [], "{$path}.attrs"),
            self::readObject($block['style'] ?? [], "{$path}.style"),
            self::readBlocks($block['children'] ?? [], "{$path}.children", $depth + 1, $ids),
            array_diff_key($block, array_flip(['id', 'type', 'version', 'attrs', 'style', 'children'])),
        );
    }

    /**
     * An object as an array. `[]` counts as an empty object, because that is
     * what PHP writes for one.
     *
     * @return array<string, mixed>
     */
    private static function readObject(mixed $value, string $path): array
    {
        if ($value instanceof stdClass) {
            return (array) $value;
        }

        if (! is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new InvalidBlockDocumentException("\"{$path}\" is not an object.");
        }

        return $value;
    }

    /**
     * Turns decoded objects into arrays wherever the array is still written
     * back as an object. An empty object, and one whose keys count up from
     * zero, would come back as a list, so they stay objects.
     */
    private static function simplify(mixed $value): mixed
    {
        if ($value instanceof stdClass) {
            $array = array_map(self::simplify(...), (array) $value);

            return array_is_list($array) ? (object) $array : $array;
        }

        return is_array($value) ? array_map(self::simplify(...), $value) : $value;
    }
}
