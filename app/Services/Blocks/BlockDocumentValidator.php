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
use App\DTO\Blocks\BlockIssue;
use App\DTO\PluginIntegration\BlockDescriptor;

/**
 * Checks the blocks of a document against their types
 *
 * Run it when a document is read as well as when it is saved: a document can
 * also arrive by import or by a direct edit.
 */
final class BlockDocumentValidator
{
    /**
     * At most one issue per attribute or style property.
     *
     * The blocks inside a block that cannot be used are not checked, since
     * they are not rendered either.
     *
     * @param  array<string, BlockDescriptor>  $types  Keyed by type, e.g. CoreBlockTypes::all()
     * @return list<BlockIssue> Empty when every block can be used
     */
    public function validate(BlockDocument $document, array $types): array
    {
        return $this->validateBlocks($document->blocks, 'blocks', [], $types);
    }

    /**
     * @param  list<Block>  $blocks
     * @param  list<string>  $ancestors  Types around the blocks, outermost first
     * @param  array<string, BlockDescriptor>  $types
     * @return list<BlockIssue>
     */
    private function validateBlocks(array $blocks, string $path, array $ancestors, array $types): array
    {
        $issues = [];

        foreach ($blocks as $index => $block) {
            $at = "{$path}.{$index}";
            $own = $this->validateBlock($block, $at, $ancestors, $types);

            array_push($issues, ...($own !== []
                ? $own
                : $this->validateBlocks($block->children, "{$at}.children", [...$ancestors, $block->type], $types)));
        }

        return $issues;
    }

    /**
     * @param  list<string>  $ancestors
     * @param  array<string, BlockDescriptor>  $types
     * @return list<BlockIssue>
     */
    private function validateBlock(Block $block, string $path, array $ancestors, array $types): array
    {
        $issue = fn (string $code, string $at) => new BlockIssue($code, $block->id, $block->type, $at);
        $type = $types[$block->type] ?? null;

        if ($type === null) {
            return [$issue(BlockIssue::UNKNOWN_TYPE, "{$path}.type")];
        }

        if ($block->version !== $type->version) {
            return [$issue(BlockIssue::UNSUPPORTED_VERSION, "{$path}.version")];
        }

        $issues = [];
        $parent = $ancestors === [] ? null : $types[end($ancestors)];

        if (! $type->isAllowedIn($parent) || array_intersect($ancestors, $type->disallowedAncestors) !== []) {
            $issues[] = $issue(BlockIssue::NOT_ALLOWED_HERE, $path);
        }

        $count = count($block->children);
        if ($count < $type->minChildren || ($type->maxChildren !== null && $count > $type->maxChildren)) {
            $issues[] = $issue(BlockIssue::INVALID_CHILD_COUNT, "{$path}.children");
        }

        $styles = array_intersect_key(BlockSchema::styles(), array_flip($type->styles));

        foreach ($this->findProblems($block->attrs, $type->configSchema) as $problem) {
            $issues[] = $issue(BlockIssue::INVALID_ATTRIBUTE, "{$path}.attrs.{$problem}");
        }
        foreach ($this->findProblems($block->style, $styles) as $problem) {
            $issues[] = $issue(BlockIssue::INVALID_STYLE, "{$path}.style.{$problem}");
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, array<string, mixed>>  $schemas
     * @return list<string> Paths of the values that are not allowed
     */
    private function findProblems(array $values, array $schemas): array
    {
        $problems = [];

        foreach ($values as $key => $value) {
            $problem = isset($schemas[$key]) ? BlockSchema::check($value, $schemas[$key]) : '';
            if ($problem !== null) {
                $problems[] = $key.$problem;
            }
        }

        return $problems;
    }
}
