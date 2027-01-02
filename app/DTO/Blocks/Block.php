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

use JsonSerializable;

/**
 * One block of a block document
 *
 * `$attrs` is the content and `$style` the appearance. What they may hold is
 * decided by the block's type, which this object does not look at: a block of
 * an unknown type is carried as it is.
 *
 * @see BlockDocument
 */
final readonly class Block implements JsonSerializable
{
    /**
     * @param  string  $id  Unique within the document, and kept when the block moves
     * @param  string  $type  '<plugin-slug>.<block-name>', or 'core.<block-name>'
     * @param  int  $version  Version of the block type that wrote the attributes
     * @param  array<string, mixed>  $attrs  Content
     * @param  array<string, mixed>  $style  Appearance
     * @param  list<Block>  $children  Blocks inside this one
     * @param  array<string, mixed>  $extra  Keys the format does not define, kept for the next save
     */
    public function __construct(
        public string $id,
        public string $type,
        public int $version = 1,
        public array $attrs = [],
        public array $style = [],
        public array $children = [],
        public array $extra = [],
    ) {}

    /**
     * The same block with other content.
     *
     * @param  array<string, mixed>  $attrs
     * @param  list<Block>  $children
     */
    public function with(array $attrs, array $children): self
    {
        return new self($this->id, $this->type, $this->version, $attrs, $this->style, $children, $this->extra);
    }

    /**
     * `attrs` and `style` are cast, because PHP would write an empty one as `[]`.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'version' => $this->version,
            'attrs' => (object) $this->attrs,
            'style' => (object) $this->style,
            'children' => $this->children,
            ...$this->extra,
        ];
    }
}
