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

namespace Tests\Unit\Services\Blocks;

use App\DTO\Blocks\BlockDocument;
use App\Services\Blocks\BlockDocumentNormalizer;
use App\Services\Blocks\CoreBlockTypes;
use Tests\TestCase;

class BlockDocumentNormalizerTest extends TestCase
{
    private const BOLD = ['type' => 'bold'];

    private const LINK = ['type' => 'link', 'href' => '/a'];

    /**
     * @return array<string, mixed> The attributes after normalising
     */
    private function normalize(array $block): array
    {
        $document = BlockDocument::fromArray(['version' => 1, 'blocks' => [$block], 'meta' => 'kept']);
        $result = (new BlockDocumentNormalizer())->normalize($document, CoreBlockTypes::all());

        $this->assertSame(['meta' => 'kept'], $result->extra);
        $this->assertSame($document->blocks[0]->id, $result->blocks[0]->id);

        return json_decode($result->toJson(), true)['blocks'][0];
    }

    public function test_text_takes_one_form(): void
    {
        $runs = [
            ['text' => ''],
            ['text' => 'a', 'marks' => []],
            ['text' => "\n"],
            ['text' => 'b', 'marks' => [self::LINK, self::BOLD]],
            ['text' => '', 'marks' => [self::BOLD]],
            ['text' => 'c', 'marks' => [self::BOLD, ['href' => '/a', 'type' => 'link']]],
            ['text' => 'd', 'marks' => [self::BOLD]],
        ];

        $this->assertSame([
            ['text' => "a\n"],
            ['text' => 'bc', 'marks' => [self::BOLD, self::LINK]],
            ['text' => 'd', 'marks' => [self::BOLD]],
        ], $this->normalize(['type' => 'core.paragraph', 'attrs' => ['text' => $runs]])['attrs']['text']);
    }

    public function test_it_reaches_list_items_and_blocks_inside_a_column(): void
    {
        $split = [['text' => 'a'], ['text' => 'b']];
        $joined = [['text' => 'ab']];
        $list = ['type' => 'core.list', 'attrs' => ['items' => [['text' => $split, 'list' => ['ordered' => true, 'items' => [['text' => $split]]]]]]];

        $result = $this->normalize(['type' => 'core.columns', 'children' => [['type' => 'core.column', 'children' => [$list]]]]);

        $this->assertSame(
            [['text' => $joined, 'list' => ['ordered' => true, 'items' => [['text' => $joined]]]]],
            $result['children'][0]['children'][0]['attrs']['items'],
        );
    }

    public function test_what_it_cannot_judge_is_left_as_it_is(): void
    {
        $split = ['text' => [['text' => 'a'], ['text' => 'b']]];
        $unsafe = ['text' => [['text' => 'a'], ['text' => 'b', 'marks' => [['type' => 'link', 'href' => 'javascript:x']]], ['text' => '']]];

        $this->assertSame($split, $this->normalize(['type' => 'example.note', 'attrs' => $split])['attrs']);
        $this->assertSame($split, $this->normalize(['type' => 'core.paragraph', 'version' => 2, 'attrs' => $split])['attrs']);
        $this->assertSame($unsafe, $this->normalize(['type' => 'core.paragraph', 'attrs' => $unsafe])['attrs']);
    }
}
