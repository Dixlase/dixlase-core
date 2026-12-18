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

namespace Tests\Unit\Services;

use App\Services\ShortcodeManager;
use Tests\TestCase;

class ShortcodeManagerTest extends TestCase
{
    private ShortcodeManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = new ShortcodeManager(app());
    }

    public function test_parse_returns_string(): void
    {
        $result = $this->manager->parse('Hello World');

        $this->assertIsString($result);
    }

    public function test_parse_without_shortcodes_returns_original(): void
    {
        $content = '<p>No shortcodes here</p>';

        $result = $this->manager->parse($content);

        $this->assertEquals($content, $result);
    }

    public function test_parse_empty_string(): void
    {
        $result = $this->manager->parse('');

        $this->assertEquals('', $result);
    }

    public function test_add_registers_shortcode(): void
    {
        $this->manager->add('test_sc', ShortcodeManagerTestShortcode::class);

        $result = $this->manager->parse('[test_sc]');
        $this->assertIsString($result);
    }

    public function test_a_registered_shortcode_is_run_in_text(): void
    {
        $this->manager->add('test_sc', ShortcodeManagerTestShortcode::class);

        $this->assertSame('<p>Before <div>Test Output</div> after</p>', $this->manager->parse('<p>Before [test_sc] after</p>'));
    }

    public function test_shortcodes_inside_code_examples_are_shown_as_written(): void
    {
        $this->manager->add('test_sc', ShortcodeManagerTestShortcode::class);

        foreach ([
            '<p>Use <code>[test_sc]</code> here</p>',
            '<p>Use <code class="inline">[test_sc limit="3"]</code> here</p>',
            "<pre><code class=\"language-text\">[test_sc]\n[test_sc]</code></pre>",
            '<PRE>[test_sc]</PRE>',
            '<textarea name="body">[test_sc]</textarea>',
            '<script>const example = "[test_sc]";</script>',
            '<style>/* [test_sc] */</style>',
        ] as $html) {
            $this->assertSame($html, $this->manager->parse($html), $html);
        }
    }

    public function test_shortcodes_around_a_code_example_are_still_run(): void
    {
        $this->manager->add('test_sc', ShortcodeManagerTestShortcode::class);

        $this->assertSame(
            '<div>Test Output</div><p><code>[test_sc]</code></p><div>Test Output</div>',
            $this->manager->parse('[test_sc]<p><code>[test_sc]</code></p>[test_sc]'),
        );
    }

    public function test_a_doubled_bracket_escapes_the_shortcode(): void
    {
        $this->manager->add('test_sc', ShortcodeManagerTestShortcode::class);

        $this->assertSame('<p>Write [test_sc] or [test_sc limit="3"]</p>', $this->manager->parse('<p>Write [[test_sc]] or [[test_sc limit="3"]]</p>'));
        $this->assertSame('<p>[test_sc]x[/test_sc]</p>', $this->manager->parse('<p>[[test_sc]x[/test_sc]]</p>'));
    }

    public function test_an_unregistered_tag_is_left_alone_and_one_extra_bracket_is_not_an_escape(): void
    {
        $this->manager->add('test_sc', ShortcodeManagerTestShortcode::class);

        $this->assertSame('<p>[other] [<div>Test Output</div></p>', $this->manager->parse('<p>[other] [[test_sc]</p>'));
    }
}

class ShortcodeManagerTestShortcode
{
    public function render(array $attributes = [], ?string $content = null): string
    {
        return '<div>Test Output</div>';
    }
}
