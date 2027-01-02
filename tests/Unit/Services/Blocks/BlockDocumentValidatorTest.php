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
use App\DTO\Blocks\BlockIssue;
use App\DTO\PluginIntegration\BlockDescriptor;
use App\Services\Blocks\BlockDocumentValidator;
use App\Services\Blocks\CoreBlockTypes;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BlockDocumentValidatorTest extends TestCase
{
    /**
     * @param  array<string, BlockDescriptor>|null  $types
     * @return list<string> 'code path'
     */
    private function issues(array $blocks, ?array $types = null): array
    {
        $issues = (new BlockDocumentValidator())->validate(
            BlockDocument::fromArray(['version' => 1, 'blocks' => $blocks]),
            $types ?? CoreBlockTypes::all(),
        );

        return array_map(fn (BlockIssue $issue) => "{$issue->code} {$issue->path}", $issues);
    }

    public function test_the_example_document_holds_every_core_type_and_is_valid(): void
    {
        $json = file_get_contents(base_path('tests/stubs/blocks/document.json'));
        $document = BlockDocument::fromJson($json);

        $this->assertSame([], (new BlockDocumentValidator())->validate($document, CoreBlockTypes::all()));
        foreach (array_keys(CoreBlockTypes::all()) as $type) {
            $this->assertStringContainsString("\"{$type}\"", $json);
        }
    }

    public function test_every_core_type_is_valid_with_its_defaults(): void
    {
        foreach (CoreBlockTypes::all() as $key => $type) {
            if ($type->allowedParents !== null || $type->minChildren > 0) {
                continue;
            }

            $this->assertSame([], $this->issues([['type' => $key, 'attrs' => $type->defaultConfig]]), $key);
        }
    }

    public function test_every_core_type_has_a_name_in_both_languages(): void
    {
        foreach (CoreBlockTypes::all() as $type) {
            $this->assertTrue(trans()->hasForLocale($type->label, 'en'), $type->label);
            $this->assertTrue(trans()->hasForLocale($type->label, 'ja'), $type->label);
        }
    }

    /**
     * @return array<string, array{array<string, mixed>, list<string>}>
     */
    public static function blocksWithAProblem(): array
    {
        $text = fn (mixed $text) => ['type' => 'core.paragraph', 'attrs' => ['text' => $text]];
        $link = fn (string $href) => $text([['text' => 'a', 'marks' => [['type' => 'link', 'href' => $href]]]]);
        $atLink = ['invalid_attribute blocks.0.attrs.text.0.marks.0'];
        $column = ['type' => 'core.column'];

        return [
            'an unknown type' => [['type' => 'example.map'], ['unknown_type blocks.0.type']],
            'a newer version' => [['type' => 'core.heading', 'version' => 2], ['unsupported_version blocks.0.version']],
            'an attribute the type does not have' => [['type' => 'core.html', 'attrs' => ['level' => 1]], ['invalid_attribute blocks.0.attrs.level']],
            'a level as text' => [['type' => 'core.heading', 'attrs' => ['level' => '2']], ['invalid_attribute blocks.0.attrs.level']],
            'a level out of range' => [['type' => 'core.heading', 'attrs' => ['level' => 7]], ['invalid_attribute blocks.0.attrs.level']],
            'text as a string' => [$text('Hello'), ['invalid_attribute blocks.0.attrs.text']],
            'a run with no text' => [$text([[]]), ['invalid_attribute blocks.0.attrs.text.0.text']],
            'an unknown mark' => [$text([['text' => 'a', 'marks' => [['type' => 'blink']]]]), $atLink],
            'a mark with another key' => [$text([['text' => 'a', 'marks' => [['type' => 'bold', 'onclick' => 'x']]]]), $atLink],
            'the same mark twice' => [$text([['text' => 'a', 'marks' => [['type' => 'bold'], ['type' => 'bold']]]]), ['invalid_attribute blocks.0.attrs.text.0.marks']],
            'two links' => [
                $text([['text' => 'a', 'marks' => [['type' => 'link', 'href' => '/a'], ['type' => 'link', 'href' => '/b']]]]),
                ['invalid_attribute blocks.0.attrs.text.0.marks'],
            ],
            'a link that runs a script' => [$link('javascript:alert(1)'), $atLink],
            'a script behind upper case and a space' => [$link(' JavaScript:alert(1)'), $atLink],
            'a script behind a tab' => [$link("java\tscript:alert(1)"), $atLink],
            'a data link' => [$link('data:text/html,x'), $atLink],
            'a link ending in a line break' => [$link("/about\n"), $atLink],
            'an empty link' => [$link(''), $atLink],
            'an image that is a script' => [['type' => 'core.image', 'attrs' => ['src' => 'javascript:x']], ['invalid_attribute blocks.0.attrs.src']],
            'a list with no items' => [['type' => 'core.list', 'attrs' => ['items' => []]], ['invalid_attribute blocks.0.attrs.items']],
            'a nested list with no items' => [
                ['type' => 'core.list', 'attrs' => ['items' => [['text' => [], 'list' => ['items' => []]]]]],
                ['invalid_attribute blocks.0.attrs.items.0.list.items'],
            ],
            'a style that is not a token' => [['type' => 'core.paragraph', 'style' => ['color' => 'red']], ['invalid_style blocks.0.style.color']],
            'a style the type does not take' => [['type' => 'core.html', 'style' => ['align' => 'end']], ['invalid_style blocks.0.style.align']],
            'free CSS' => [['type' => 'core.html', 'style' => ['position' => 'fixed']], ['invalid_style blocks.0.style.position']],
            'CSS inside a length' => [['type' => 'core.html', 'style' => ['spacing' => ['top' => '1px;color:red']]], ['invalid_style blocks.0.style.spacing.top']],
            'every problem of a block' => [
                ['type' => 'core.heading', 'attrs' => ['level' => 0, 'text' => 1], 'style' => ['align' => 'up']],
                ['invalid_attribute blocks.0.attrs.level', 'invalid_attribute blocks.0.attrs.text', 'invalid_style blocks.0.style.align'],
            ],
            'a column at the top' => [$column, ['not_allowed_here blocks.0']],
            'columns with no column' => [['type' => 'core.columns'], ['invalid_child_count blocks.0.children']],
            'too many columns' => [['type' => 'core.columns', 'children' => array_fill(0, 5, $column)], ['invalid_child_count blocks.0.children']],
            'text directly in columns' => [
                ['type' => 'core.columns', 'children' => [['type' => 'core.paragraph']]],
                ['not_allowed_here blocks.0.children.0'],
            ],
            'columns inside columns' => [
                ['type' => 'core.columns', 'children' => [['type' => 'core.column', 'children' => [['type' => 'core.columns', 'children' => [$column]]]]]],
                ['not_allowed_here blocks.0.children.0.children.0'],
            ],
            'a block inside a paragraph' => [['type' => 'core.paragraph', 'children' => [['type' => 'core.html']]], ['invalid_child_count blocks.0.children']],
        ];
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  list<string>  $expected
     */
    #[DataProvider('blocksWithAProblem')]
    public function test_a_problem_is_reported_where_it_is(array $block, array $expected): void
    {
        $this->assertSame($expected, $this->issues([$block]));
    }

    public function test_links_that_are_safe_to_follow_are_accepted(): void
    {
        foreach (['https://example.com/a?b=1#c', 'HTTP://example.com', 'mailto:a@example.com', 'tel:+81312345678', '/about', '#top', '?page=2', '/会社'] as $href) {
            $this->assertSame([], $this->issues([
                ['type' => 'core.paragraph', 'attrs' => ['text' => [['text' => 'a', 'marks' => [['type' => 'link', 'href' => $href]]]]]],
            ]), $href);
        }
    }

    public function test_the_other_blocks_are_checked_after_one_with_a_problem(): void
    {
        $this->assertSame(
            ['unknown_type blocks.0.type', 'invalid_attribute blocks.2.attrs.level'],
            $this->issues([['type' => 'example.map'], ['type' => 'core.html'], ['type' => 'core.heading', 'attrs' => ['level' => 9]]]),
        );
    }

    public function test_an_extension_block_is_refused_at_any_depth_inside_a_type_it_names(): void
    {
        $types = [...CoreBlockTypes::all(), 'example.hero' => new BlockDescriptor('example.hero', 'Hero', disallowedAncestors: ['core.columns'])];
        $hero = ['type' => 'example.hero'];

        $this->assertSame([], $this->issues([$hero], $types));
        $this->assertSame(
            ['not_allowed_here blocks.0.children.0.children.0'],
            $this->issues([['type' => 'core.columns', 'children' => [['type' => 'core.column', 'children' => [$hero]]]]], $types),
        );
    }

    public function test_a_schema_keyword_that_would_not_be_applied_is_refused(): void
    {
        $types = ['example.map' => new BlockDescriptor('example.map', 'Map', configSchema: ['zoom' => ['type' => 'integer', 'multipleOf' => 2]])];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('multipleOf');

        $this->issues([['type' => 'example.map', 'attrs' => ['zoom' => 3]]], $types);
    }
}
