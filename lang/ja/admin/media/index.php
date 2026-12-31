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
    'heading' => 'メディアマスター',
    'description' => 'アップロードされた画像、動画、ドキュメントなどのメディアファイルを管理します。',
    'upload_new_file' => '新しいファイルをアップロード',
    'no_files' => 'ファイルがありません',
    'upload_first_file' => '最初のファイルをアップロードしてください',
    'preview' => 'プレビュー',
    'download' => 'ダウンロード',
    'delete' => '削除',
    'delete_message' => '「{fileName}」を削除しますか？<br>この操作は取り消せません。',

    'success' => [
        'uploaded' => 'ファイルがアップロードされました。',
        'uploaded_count' => ':count件のファイルがアップロードされました。',
        'deleted' => 'ファイルが削除されました。',
        'deleted_count' => ':count件のファイルを削除しました。',
        'updated' => 'メディア情報が更新されました。',
    ],

    'error' => [
        'save_failed' => 'ファイルの保存に失敗しました。',
        'file_not_exists' => 'ファイルが存在しません。',
        'bulk_delete_partial' => ':count件のファイルを削除できませんでした。',
        'delete_not_allowed' => 'ファイルを削除する権限がありません。',
    ],

    'bulk' => [
        'enter_select' => '選択',
        'exit_select' => '完了',
        'select_all' => 'このページのすべてを選択',
        'clear' => '選択を解除',
        'selected_count' => ':count件を選択中',
        'delete_selected' => '選択したファイルを削除',
        'confirm_title' => '選択したファイルを削除',
        'confirm_message' => '<strong>:count</strong>件の選択したファイルを削除しますか？<br>この操作は取り消せません。',
    ],

    'types' => [
        'image' => '画像',
        'video' => '動画',
        'audio' => '音声',
        'document' => 'ドキュメント',
    ],

    'search' => [
        'file_name_placeholder' => 'ファイル名・代替テキスト・キャプション・説明・タグで検索',
        'date_from' => '開始日',
        'date_to' => '終了日',
    ],
];
