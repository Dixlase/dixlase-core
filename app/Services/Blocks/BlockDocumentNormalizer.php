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

use App\DTO\Blocks\Block;
use App\DTO\Blocks\BlockDocument;
use App\DTO\PluginIntegration\BlockDescriptor;

/**
 * Gives equal text one form, so that equal documents are stored the same
 *
 * Run it before saving. Neighbouring runs with the same marks are joined,
 * empty runs are dropped, and marks are put in one order. Text that is not
 * valid, and a block whose type is not known, are left as they are.
 */
final class BlockDocumentNormalizer
{
    private const MARK_ORDER = ['bold', 'italic', 'link'];

    /**
     * @param  array<string, BlockDescriptor>  $types  Keyed by type, e.g. CoreBlockTypes::all()
     */
    public function normalize(BlockDocument $document, array $types): BlockDocument
    {
        return new BlockDocument($this->normalizeBlocks($document->blocks, $types), $document->extra);
    }

    /**
     * @param  list<Block>  $blocks
     * @param  array<string, BlockDescriptor>  $types
     * @return list<Block>
     */
    private function normalizeBlocks(array $blocks, array $types): array
    {
        return array_map(function (Block $block) use ($types) {
            $type = $types[$block->type] ?? null;
            if ($type === null || $type->version !== $block->version) {
                return $block;
            }

            $attrs = $block->attrs;
            foreach ($attrs as $key => $value) {
                $schema = $type->configSchema[$key] ?? [];
                $shape = $schema['$ref'] ?? null;

                if (in_array($shape, ['#/$defs/text', '#/$defs/listItems'], true) && BlockSchema::check($value, $schema) === null) {
                    $attrs[$key] = $shape === '#/$defs/text' ? $this->normalizeText($value) : $this->normalizeItems($value);
                }
            }

            return $block->with($attrs, $this->normalizeBlocks($block->children, $types));
        }, $blocks);
    }

    /**
     * @param  list<array{text: string, marks?: list<array<string, string>>}>  $runs
     * @return list<array{text: string, marks?: list<array<string, string>>}>
     */
    private function normalizeText(array $runs): array
    {
        $result = [];
        $previous = null;

        foreach ($runs as $run) {
            if ($run['text'] === '') {
                continue;
            }

            $marks = $run['marks'] ?? [];
            usort($marks, fn (array $a, array $b) => array_search($a['type'], self::MARK_ORDER, true) <=> array_search($b['type'], self::MARK_ORDER, true));

            // `==` compares marks without regard to the order of their keys.
            if ($previous !== null && ($result[$previous]['marks'] ?? []) == $marks) {
                $result[$previous]['text'] .= $run['text'];

                continue;
            }

            $result[] = $marks === [] ? ['text' => $run['text']] : ['text' => $run['text'], 'marks' => $marks];
            $previous = array_key_last($result);
        }

        return $result;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function normalizeItems(array $items): array
    {
        return array_map(function (array $item) {
            $item['text'] = $this->normalizeText($item['text']);
            if (isset($item['list'])) {
                $item['list']['items'] = $this->normalizeItems($item['list']['items']);
            }

            return $item;
        }, $items);
    }
}
