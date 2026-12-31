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
    'heading' => 'メディアアップロード',
    'description' => '画像、動画、ドキュメントなどのファイルをアップロードします。許可されたファイルタイプとサイズ制限が適用されます。',
    'select_file' => 'メディアファイルを選択',
    'drag_drop_text' => 'ここにファイルをドラッグするか、クリックしてアップロード',
    'supported_formats' => '対応形式:',
    'no_file_types_allowed' => '許可されたファイルタイプがないため、アップロードできません。メディア設定で1つ以上オンにしてください。',
    'multiple_files_hint' => '複数ファイルを一度に選択できます',
    'upload_progress' => 'アップロード進捗',
    'back_to_list' => 'メディア一覧に戻る',
    'files_failed' => '件のファイルがアップロードに失敗しました。',

    'settings_heading' => '現在のメディア設定',
    'settings_heading_auto' => '現在のメディア設定（自動設定）',
    'allowed_file_types' => '許可されたファイルタイプ',
    'size_limits' => 'ファイルサイズ上限',
    'security_status' => 'セキュリティ',

    'error' => [
        'file_not_found' => 'ファイルが見つかりません。',
        'upload_failed' => 'アップロードに失敗しました。',
        'upload_failed_status' => 'アップロードに失敗しました（:status）。',
        'network' => 'サーバーにつながらず、アップロードできませんでした。接続を確かめて、もう一度試してください。',
    ],
];
