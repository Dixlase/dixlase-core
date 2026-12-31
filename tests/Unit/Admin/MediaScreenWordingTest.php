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

namespace Tests\Unit\Admin;

use Tests\TestCase;

/**
 * The media screens' texts match what the screens do (#1510).
 */
class MediaScreenWordingTest extends TestCase
{
    private const LOCALES = ['en', 'ja'];

    public function test_the_list_heading_matches_its_menu_label(): void
    {
        foreach (self::LOCALES as $locale) {
            $this->assertSame(
                __('admin/navigation.media.index', [], $locale),
                __('admin/media/index.heading', [], $locale),
                "heading ({$locale})",
            );
        }
    }

    public function test_the_search_help_names_every_field_the_search_reads(): void
    {
        $expected = [
            'en' => ['file name', 'alt text', 'caption', 'description', 'tag'],
            'ja' => ['ファイル名', '代替テキスト', 'キャプション', '説明', 'タグ'],
        ];

        foreach ($expected as $locale => $fields) {
            $text = __('admin/media/index.search.file_name_placeholder', [], $locale);
            foreach ($fields as $field) {
                $this->assertStringContainsString($field, $text, "search help ({$locale})");
            }
        }
    }

    public function test_the_caption_and_alt_text_help_fits_any_file(): void
    {
        foreach (['common.caption_placeholder', 'common.alt_text_placeholder'] as $key) {
            $this->assertStringNotContainsStringIgnoringCase('image', __($key, [], 'en'), "{$key} (en)");
            $this->assertStringNotContainsString('画像', __($key, [], 'ja'), "{$key} (ja)");
        }
    }
}
