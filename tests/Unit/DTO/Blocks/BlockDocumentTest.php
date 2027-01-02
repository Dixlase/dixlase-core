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

namespace Tests\Unit\DTO\Blocks;

use App\DTO\Blocks\BlockDocument;
use App\Exceptions\InvalidBlockDocumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BlockDocumentTest extends TestCase
{
    public function test_a_document_with_an_unknown_block_is_written_back_unchanged(): void
    {
        $json = '{"version":1,"blocks":['
            .'{"id":"b_1","type":"core.heading","version":1,"attrs":{"level":2,"text":[{"text":"会社/概要"}]},"style":{},"children":[]},'
            .'{"id":"b_2","type":"example.map","version":3,"attrs":{"empty":{},"list":[],"keys":{"0":"a","1":{}},"zoom":1.0,"none":null},"style":{"glow":{}},"children":['
            .'{"id":"b_3","type":"example.pin","version":1,"attrs":{},"style":{},"children":[],"note":"kept"}]}'
            .'],"meta":{"tool":{}}}';

        $this->assertSame($json, BlockDocument::fromJson($json)->toJson());
    }

    public function test_keys_with_a_default_may_be_left_out(): void
    {
        $block = BlockDocument::fromJson('{"version":1,"blocks":[{"id":"b_1","type":"core.paragraph"}]}')->blocks[0];

        $this->assertSame([1, [], [], []], [$block->version, $block->attrs, $block->style, $block->children]);
    }

    public function test_an_empty_list_is_read_as_an_empty_object_and_written_as_one(): void
    {
        $json = BlockDocument::fromJson('{"version":1,"blocks":[{"id":"b_1","type":"core.paragraph","attrs":[],"style":[]}]}')->toJson();

        $this->assertStringContainsString('"attrs":{},"style":{}', $json);
    }

    public function test_attributes_whose_names_are_numbers_stay_an_object(): void
    {
        $json = '{"version":1,"blocks":[{"id":"b_1","type":"example.map","version":1,"attrs":{"0":"a"},"style":{},"children":[]}]}';

        $this->assertSame($json, BlockDocument::fromJson($json)->toJson());
    }

    public function test_missing_malformed_and_repeated_ids_are_replaced_and_the_first_one_keeps_its_own(): void
    {
        $document = BlockDocument::fromArray(['version' => 1, 'blocks' => [
            ['id' => 'same', 'type' => 'core.columns', 'children' => [['id' => 'same', 'type' => 'core.column']]],
            ['id' => 'same', 'type' => 'core.paragraph'],
            ['type' => 'core.paragraph'],
            ['id' => 'has space', 'type' => 'core.paragraph'],
            ['id' => 7, 'type' => 'core.paragraph'],
        ]]);

        $ids = [$document->blocks[0]->children[0]->id, ...array_column($document->blocks, 'id')];

        $this->assertSame('same', $document->blocks[0]->id);
        $this->assertCount(6, array_unique($ids));
        foreach ($ids as $id) {
            $this->assertMatchesRegularExpression('/'.BlockDocument::ID_PATTERN.'/D', $id);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function brokenDocuments(): array
    {
        $block = fn (string $block) => ['{"version":1,"blocks":['.$block.']}'];

        return [
            'not JSON' => ['<p>Hello</p>'],
            'empty text' => [''],
            'a string' => ['"text"'],
            'a list' => ['[]'],
            'an empty object' => ['{}'],
            'no version' => ['{"blocks":[]}'],
            'another version' => ['{"version":2,"blocks":[]}'],
            'the version as text' => ['{"version":"1","blocks":[]}'],
            'no blocks' => ['{"version":1}'],
            'blocks is an object' => ['{"version":1,"blocks":{"a":{"type":"core.paragraph"}}}'],
            'blocks is an empty object' => ['{"version":1,"blocks":{}}'],
            'a block that is not an object' => $block('"core.paragraph"'),
            'a block with no type' => $block('{}'),
            'a type with no owner' => $block('{"type":"paragraph"}'),
            'a type with a line break' => $block('{"type":"core.paragraph\n"}'),
            'a block version of 0' => $block('{"type":"core.paragraph","version":0}'),
            'attributes as a list' => $block('{"type":"core.paragraph","attrs":["a"]}'),
            'a style as text' => $block('{"type":"core.paragraph","style":"color: red"}'),
            'children that are not a list' => $block('{"type":"core.column","children":"a"}'),
        ];
    }

    #[DataProvider('brokenDocuments')]
    public function test_a_broken_envelope_is_refused(string $json): void
    {
        $this->expectException(InvalidBlockDocumentException::class);

        BlockDocument::fromJson($json);
    }

    public function test_a_document_nested_too_deep_is_refused(): void
    {
        $nest = function (int $levels): array {
            $blocks = [];
            for ($i = 0; $i < $levels; $i++) {
                $blocks = [['type' => 'example.box', 'children' => $blocks]];
            }

            return ['version' => 1, 'blocks' => $blocks];
        };

        $this->assertCount(1, BlockDocument::fromArray($nest(BlockDocument::MAX_DEPTH))->blocks);

        $this->expectException(InvalidBlockDocumentException::class);
        BlockDocument::fromArray($nest(BlockDocument::MAX_DEPTH + 1));
    }
}
