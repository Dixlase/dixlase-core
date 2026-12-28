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

namespace Tests\Unit\Enums;

use App\Enums\AppearanceMode;
use Tests\TestCase;

/**
 * Each appearance mode is shown by its translated name, never by a
 * translation key (issue #1384).
 */
class AppearanceModeLabelTest extends TestCase
{
    public function test_labels_are_translated_in_english_and_japanese(): void
    {
        $expected = [
            'en' => ['Auto (Follow System Setting)', 'Light', 'Dark'],
            'ja' => ['自動（PC設定に従う）', 'ライト', 'ダーク'],
        ];

        foreach ($expected as $locale => $labels) {
            app()->setLocale($locale);

            $this->assertSame(
                $labels,
                array_map(fn (AppearanceMode $mode) => $mode->label(), AppearanceMode::cases()),
                "Appearance labels in {$locale}"
            );
        }
    }

    public function test_translation_options_point_at_existing_keys(): void
    {
        foreach (AppearanceMode::translationOptions() as $key) {
            $this->assertTrue(trans()->has($key, 'en'), "{$key} exists in en");
            $this->assertTrue(trans()->has($key, 'ja'), "{$key} exists in ja");
        }
    }
}
