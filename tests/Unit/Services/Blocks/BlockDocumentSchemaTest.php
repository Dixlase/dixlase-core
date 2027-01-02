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

use App\DTO\PluginIntegration\BlockDescriptor;
use App\Services\Blocks\BlockDocumentSchema;
use App\Services\Blocks\CoreBlockTypes;
use Tests\TestCase;

class BlockDocumentSchemaTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function definitions(array $extra = []): array
    {
        $json = json_encode((new BlockDocumentSchema())->build([...CoreBlockTypes::all(), ...$extra]), JSON_THROW_ON_ERROR);

        return json_decode($json, true)['$defs'];
    }

    /**
     * @return list<string>
     */
    private function types(array $items): array
    {
        return array_map(fn (array $option) => str_replace('#/$defs/', '', $option['$ref']), $items['anyOf']);
    }

    public function test_every_reference_resolves(): void
    {
        $definitions = $this->definitions();
        preg_match_all('~"#/\$defs/([^"]+)"~', json_encode($definitions, JSON_UNESCAPED_SLASHES), $matches);

        $this->assertNotEmpty($matches[1]);
        $this->assertSame([], array_values(array_diff(array_unique($matches[1]), array_keys($definitions))));
    }

    public function test_an_empty_set_of_properties_is_written_as_an_object(): void
    {
        $json = json_encode((new BlockDocumentSchema())->build(CoreBlockTypes::all()));

        $this->assertStringNotContainsString('"properties":[]', $json);
    }

    public function test_it_says_what_goes_inside_what(): void
    {
        $definitions = $this->definitions();

        $this->assertSame(['core.column'], $this->types($definitions['core.columns']['properties']['children']['items']));

        $inColumn = $this->types($definitions['core.column']['properties']['children']['items']);
        $this->assertContains('core.paragraph', $inColumn);
        $this->assertContains('unknownBlock', $inColumn);
        $this->assertNotContains('core.columns', $inColumn);
        $this->assertNotContains('core.column', $inColumn);
        $this->assertSame(0, $definitions['core.paragraph']['properties']['children']['maxItems']);
    }

    public function test_an_extension_block_is_included_with_its_defaults(): void
    {
        $definitions = $this->definitions(['example.map' => new BlockDescriptor(
            'example.map',
            'Map',
            configSchema: ['zoom' => ['type' => 'integer']],
            defaultConfig: ['zoom' => 10],
            version: 2,
        )]);

        $this->assertSame(['type' => 'integer', 'default' => 10], $definitions['example.map']['properties']['attrs']['properties']['zoom']);
        $this->assertSame(['type', 'version'], $definitions['example.map']['required']);
        $this->assertContains('example.map', $definitions['unknownBlock']['properties']['type']['not']['anyOf'][1]['enum']);
    }
}
