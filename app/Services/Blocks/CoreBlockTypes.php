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

use App\DTO\PluginIntegration\BlockDescriptor;

/**
 * The block types core defines
 *
 * They are what makes a document readable with no extension installed. A block
 * that lists content belongs to the extension that owns the content, so there
 * is none here.
 */
final class CoreBlockTypes
{
    public const MAX_COLUMNS = 4;

    private const TEXT_STYLES = ['align', 'color', 'background', 'spacing'];

    /**
     * @return array<string, BlockDescriptor> Keyed by type
     */
    public static function all(): array
    {
        $text = ['$ref' => '#/$defs/text'];
        $url = ['$ref' => '#/$defs/url'];
        $string = ['type' => 'string'];

        $types = [
            self::describe('paragraph', 'fa-paragraph', ['text' => $text], ['text' => []], self::TEXT_STYLES),
            self::describe(
                'heading',
                'fa-heading',
                ['text' => $text, 'level' => ['type' => 'integer', 'enum' => [1, 2, 3, 4, 5, 6]]],
                ['text' => [], 'level' => 2],
                self::TEXT_STYLES,
            ),
            self::describe(
                'list',
                'fa-list-ul',
                ['items' => ['$ref' => '#/$defs/listItems'], 'ordered' => ['type' => 'boolean']],
                ['items' => [['text' => []]], 'ordered' => false],
                ['color', 'background', 'spacing'],
            ),
            self::describe(
                'image',
                'fa-image',
                ['src' => $url, 'alt' => $string, 'caption' => $string],
                ['src' => '', 'alt' => '', 'caption' => ''],
                ['align', 'spacing'],
            ),
            self::describe('quote', 'fa-quote-left', ['text' => $text, 'cite' => $string], ['text' => [], 'cite' => ''], self::TEXT_STYLES),
            self::describe('embed', 'fa-film', ['url' => $url], ['url' => ''], ['align', 'spacing']),
            self::describe('html', 'fa-code', ['html' => [...$string, 'format' => 'multiline']], ['html' => ''], ['spacing']),
            self::describe(
                'button',
                'fa-hand-pointer',
                ['label' => $string, 'url' => $url, 'variant' => ['type' => 'string', 'enum' => ['primary', 'secondary']]],
                ['label' => '', 'url' => '', 'variant' => 'primary'],
                ['align', 'spacing'],
            ),
            self::describe('columns', 'fa-columns', styles: ['background', 'spacing'], nesting: [
                'minChildren' => 1,
                'maxChildren' => self::MAX_COLUMNS,
                'allowedChildren' => ['core.column'],
                'disallowedAncestors' => ['core.column'],
            ]),
            self::describe('column', 'fa-square', styles: ['background'], nesting: [
                'maxChildren' => null,
                'allowedParents' => ['core.columns'],
            ]),
        ];

        return array_column($types, null, 'key');
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $defaults
     * @param  list<string>  $styles
     * @param  array{minChildren?: int, maxChildren?: int|null, allowedChildren?: list<string>, allowedParents?: list<string>, disallowedAncestors?: list<string>}  $nesting
     */
    private static function describe(
        string $name,
        string $icon,
        array $schema = [],
        array $defaults = [],
        array $styles = [],
        array $nesting = [],
    ): BlockDescriptor {
        return new BlockDescriptor(
            key: "core.{$name}",
            label: "blocks.{$name}",
            icon: $icon,
            configSchema: $schema,
            defaultConfig: $defaults,
            usableIn: ['editor'],
            source: 'core',
            styles: $styles,
            minChildren: $nesting['minChildren'] ?? 0,
            maxChildren: array_key_exists('maxChildren', $nesting) ? $nesting['maxChildren'] : 0,
            allowedChildren: $nesting['allowedChildren'] ?? null,
            allowedParents: $nesting['allowedParents'] ?? null,
            disallowedAncestors: $nesting['disallowedAncestors'] ?? [],
        );
    }
}
