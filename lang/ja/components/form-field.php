<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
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

return [
    'types' => [
        'text' => 'テキスト',
        'textarea' => '複数行のテキスト',
        'number' => '数値',
        'toggle' => 'オン / オフ',
        'select' => 'セレクトボックス',
        'radio' => 'ラジオボタン',
        'checkboxes' => 'チェックボックス',
        'date' => '日付',
        'datetime' => '日時',
        'url' => 'URL',
        'image' => '画像',
        'video' => '動画',
        'document' => '文書',
    ],
    'media' => [
        'choose' => [
            'image' => '画像を選ぶ',
            'video' => '動画を選ぶ',
            'document' => '文書を選ぶ',
        ],
        'not_found' => 'このメディアはもうありません。選び直してください。',
        'wrong_kind' => [
            'image' => '画像を選んでください。',
            'video' => '動画を選んでください。',
            'document' => '文書（PDF、Word、テキスト）を選んでください。',
        ],
    ],
    'select_placeholder' => '選んでください',
    'radio_none' => '選択しない',
    'stale_choice' => '保存されていた値「:value」は、いまは選択肢にありません。選び直してください。',
];
