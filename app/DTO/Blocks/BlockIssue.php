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
 * Why one block of a document cannot be used
 *
 * The block stays in the document. It is not rendered.
 */
final readonly class BlockIssue implements JsonSerializable
{
    /** No extension that is present offers this type. */
    public const UNKNOWN_TYPE = 'unknown_type';

    /** The block was written by another version of its type. */
    public const UNSUPPORTED_VERSION = 'unsupported_version';

    /** An attribute the type does not have, or a value it does not allow. */
    public const INVALID_ATTRIBUTE = 'invalid_attribute';

    /** A style property the type does not take, or a value it does not allow. */
    public const INVALID_STYLE = 'invalid_style';

    /** The type may not be placed where the block is. */
    public const NOT_ALLOWED_HERE = 'not_allowed_here';

    /** The block holds too few or too many blocks. */
    public const INVALID_CHILD_COUNT = 'invalid_child_count';

    /**
     * @param  string  $code  One of the constants of this class
     * @param  string  $blockId  Id of the block
     * @param  string  $blockType  Type of the block
     * @param  string  $path  Where the problem is, e.g. 'blocks.0.children.1.attrs.level'
     */
    public function __construct(
        public string $code,
        public string $blockId,
        public string $blockType,
        public string $path,
    ) {}

    /**
     * @return array<string, string>
     */
    public function jsonSerialize(): array
    {
        return [
            'code' => $this->code,
            'block_id' => $this->blockId,
            'block_type' => $this->blockType,
            'path' => $this->path,
        ];
    }
}
