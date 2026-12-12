<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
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
    'tab_content' => 'コンテンツ',
    'tab_css' => 'CSS',
    'tab_js' => 'JavaScript',
    'insert_image' => '画像を挿入',
    'insert_image_help' => 'メディアライブラリから画像を選び、カーソルの位置に挿入します',
    'insert_embed' => '埋め込みを挿入',
    'insert_embed_help' => 'YouTube の動画、X のポスト、GitHub のリポジトリをカーソルの位置に埋め込みます',
    'insert_link' => 'リンクを挿入',
    'insert_link_help' => '選んだ文字や画像にリンクを付けるか、カーソルの位置にリンクを挿入します（Cmd/Ctrl+K）',
    'link' => [
        'title' => 'リンクを挿入',
        'url' => 'URL',
        'url_help' => 'Web のアドレス（https://）、mailto:、tel:、/ で始まるサイト内のパス、# で始まるアンカーが使えます。',
        'url_invalid' => 'https:// のアドレス、mailto:、tel:、/ で始まるパス、# で始まるアンカーのどれかを入力してください',
        'text' => 'テキスト',
        'text_help' => '空のときは、URL をそのまま表示します。',
        'image_selected' => '選んだ画像がリンクになります。',
        'new_window' => '新しいウィンドウで開く',
        'insert' => '挿入',
    ],
    'embed' => [
        'title' => '埋め込みを挿入',
        'service' => 'サービス',
        'url' => 'URL',
        'url_help' => '動画、ポスト、リポジトリのアドレスを貼り付けてください。サービスの形に合わない URL は、ただのリンクとして表示されます。',
        'url_invalid' => 'https:// で始まる URL を入力してください',
        'insert' => '挿入',
        'youtube_title' => 'YouTube の動画',
        'x_title' => ':user のポスト',
    ],

    'editor_type_locked_help' => 'エディタータイプは作成後に変更できません。変更するにはリセットして再作成してください。',

    'storage_section' => '保存設定',
    'storage_type_label' => '保存方法',
    'storage_file_path' => 'ファイルパス:',
    'storage_file_warning' => 'ファイル保存形式ではローカルエディタやGitで直接ファイルを編集できますが、管理画面を経由しない変更はリビジョン履歴に記録されません。履歴を残したい場合は必ず管理画面から保存してください。',
    'storage_type_locked_help' => '保存形式は初回作成時のみ選択できます。変更するにはリセットして再作成してください。',

    'preview_tab_edit' => '編集',
    'preview_tab_preview' => 'プレビュー',
    'preview_loading' => 'プレビューを読み込み中...',
    'preview_error' => 'プレビューの読み込みに失敗しました。',
    'preview_empty' => 'プレビューするコンテンツを入力してください。',

    // 共通プレビューペイン
    'preview_title' => 'プレビュー',
    'preview_show' => 'プレビューを表示',
    'preview_hide' => 'プレビューを非表示',
    'device_mobile' => 'モバイル',
    'device_tablet' => 'タブレット',
    'device_desktop' => 'デスクトップ',
    'device_free' => 'フリーサイズ',
    'preview_width' => '幅',
    'preview_height' => '高さ',
    'scroll_to_editor' => 'エディタに移動',
    'scroll_to_preview' => 'プレビューに移動',

    // 別タブプレビュー
    'new_tab_preview' => 'プレビュー',
    'new_tab_preview_help' => '保存する前に、今の内容を別のタブでプレビューします。もう一度押すと、同じタブを入れ替えます。',

    // Public URL under the preview button
    'public_url_label' => '公開先',
    'planned_url_label' => '公開予定の URL',
    'public_url_open' => '新しいタブで開く',
    'public_url_copy' => 'URL をコピー',
    'public_url_copied' => 'コピーしました',
    'public_url_from_title' => 'スラッグが空のときは、保存したときにタイトルから作ります。',
    'public_url_changes_on_save' => '保存すると URL が変わります。',

    // Publish settings section
    'publish_section' => '公開設定',
    'publish_status' => 'ステータス',
    'publish_published_at' => '公開日時',
    'publish_published_at_help' => 'サイトに出す日時です。予約公開では必須です。',
    'publish_end_at' => '終了日時',
    'publish_summary_scheduled' => '予約: :date',

    // Source language field
    'source_language_label' => '言語',
    'source_language_help' => 'これを書く言語です。ほかの言語は、保存後に翻訳として追加します。',
    'source_language_change_help' => 'これを書いている言語です。変えても本文はそのままで、選んだ言語の翻訳があれば今の言語へ移ります。',
    'source_language_confirm' => 'それでも変える（:oldには独自の文章がなくなり、この本文が表示されます）',
    'source_language_unconfirmed' => '選んだ言語の翻訳がないため、:oldに独自の文章がなくなります。保存するには変更を確認してください。',
];
