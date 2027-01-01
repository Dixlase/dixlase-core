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
    // パンくず用（ナビゲーションラベルと同じ）
    'heading' => 'フロントページ管理',
    'description' => 'フロントページのコンテンツを管理します。',

    'index' => [
        'heading' => 'フロントページマスター',
        'description' => 'フロントページのコンテンツを管理します。作成・編集・リセットが行えます。',

        'content_exists_title' => 'フロントページコンテンツ',
        'language' => '言語',
        'editor_type' => 'エディタータイプ',
        'storage_type' => '保存方法',
        'last_updated' => '最終更新',

        'edit_button' => 'コンテンツを編集',
        'reset_button' => 'リセット',

        'no_content_title' => 'コンテンツがありません',
        'no_content_description' => 'フロントページのコンテンツはまだ作成されていません。下のボタンから作成してください。',
        'create_button' => 'フロントページを作成',

        'reset_success' => 'フロントページのコンテンツをリセットしました。',
    ],

    'create' => [
        'script_authoring_denied' => 'HTML のエディタは管理者が使えます。Markdown を選ぶか、管理者に依頼してください。',
        'heading' => 'フロントページ作成',
        'description' => '言語とエディタータイプを選んでフロントページのコンテンツを作成します。',

        'lang_label' => '言語',
        'editor_type_label' => 'エディタータイプ',
        'editor_type_help' => 'エディタータイプは新規作成時のみ選択でき、保存後は変更できません。',
        'content_label' => 'コンテンツ',
        'content_placeholder' => 'フロントページのコンテンツを入力...',

        'custom_css_placeholder' => 'カスタムCSSスタイルを入力...',
        'custom_js_placeholder' => 'カスタムJavaScriptを入力...',

        'preview_button' => 'プレビュー',
        'preview_help' => 'このフォームの内容を、保存していなくても、サイトでの表示のまま新しいタブで開きます。',

        'confirm_title' => 'フロントページを作成',
        'confirm_message' => '選択した設定でフロントページのコンテンツを作成しますか？',

        'create_success' => 'フロントページのコンテンツを作成しました。',

        'sidebar_open' => 'サイドバーを開く',
        'sidebar_close' => 'サイドバーを閉じる',

        'validation' => [
            'lang_required' => '言語を選択してください。',
            'lang_in' => '選択された言語はサポートされていません。',
            'editor_type_required' => 'エディタータイプを選択してください。',
            'editor_type_in' => '選択されたエディタータイプは無効です。',
            'storage_type_required' => '保存方法を選択してください。',
            'storage_type_in' => '選択された保存方法は無効です。',
            'content_max' => 'コンテンツは500,000文字以内で入力してください。',
            'custom_js_max' => 'JavaScriptは500,000文字以内で入力してください。',
            'custom_css_max' => 'CSSは500,000文字以内で入力してください。',
        ],
    ],

    'edit' => [
        'script_authoring_denied' => 'このフロントページは HTML のエディタを使っています。変更できるのは管理者だけです。内容・CSS・JavaScript はそのままにしました。',
        'heading' => 'フロントページ編集',
        'description' => 'フロントページのコンテンツを編集します。',

        'meta_section' => 'メタ情報',
        'revisions_section' => 'リビジョン',
        'revisions_button' => 'リビジョン履歴',
        'storage_locked_help' => '保存形式は初回作成時のみ選択できます。変更するにはリセットして再作成してください。',
        'storage_file_path' => 'ファイルパス:',
        'editor_type_label' => 'エディタータイプ',
        'lang_label' => '言語',
        'content_label' => 'コンテンツ',
        'content_placeholder' => 'フロントページのコンテンツを入力...',

        'custom_css_placeholder' => 'カスタムCSSスタイルを入力...',
        'custom_js_placeholder' => 'カスタムJavaScriptを入力...',

        'preview_button' => 'プレビュー',
        'preview_help' => 'このフォームの内容を、保存していなくても、サイトでの表示のまま新しいタブで開きます。',

        'confirm_title' => '変更を保存',
        'confirm_message' => 'フロントページのコンテンツへの変更を保存しますか？',

        'save_success' => 'フロントページのコンテンツを更新しました。',
        'discard_file_success' => 'ファイルの変更を破棄しました。ファイルを反映済みの内容に戻しました。',
        'publish_file_success' => 'ファイルの変更を反映しました。',

        'sidebar_open' => 'サイドバーを開く',
        'sidebar_close' => 'サイドバーを閉じる',

        'preview_title' => 'プレビュー',
        'preview_show' => 'プレビューを表示',
        'preview_hide' => 'プレビューを非表示',
        'scroll_to_editor' => 'エディタに移動',
        'scroll_to_preview' => 'プレビューに移動',
        'device_mobile' => 'モバイル',
        'device_tablet' => 'タブレット',
        'device_desktop' => 'デスクトップ',
        'device_free' => 'フリーサイズ',
        'preview_width' => '幅',
        'preview_height' => '高さ',

        'reset_section_title' => '危険な操作',
        'reset_description' => 'フロントページのコンテンツをリセットします。この操作は元に戻せません。',
        'reset_button' => 'リセット',

        'validation' => [
            'content_max' => 'コンテンツは500,000文字以内で入力してください。',
            'custom_js_max' => 'JavaScriptは500,000文字以内で入力してください。',
            'custom_css_max' => 'CSSは500,000文字以内で入力してください。',
        ],
    ],

    // The reset confirmation, shared by the master and edit screens
    'reset' => [
        'confirm_title' => 'フロントページのリセット',
        'confirm' => 'フロントページをリセットしますか？コンテンツ、CSS、JavaScript、リビジョン履歴が削除されます。ファイルで保存しているときは、そのファイルも削除されます。この操作は元に戻せません。',
        'button' => 'リセット',
    ],

    'settings' => [
        'heading' => 'フロントページ設定',
        'description' => 'フロントページの設定を行います。',

        'publish_mode_help' => 'フロントページをファイルで保存しているときに使われます。変更すると監査ログに記録されます。',
        'file_save_unavailable' => 'ファイルの保存ですぐ表示は、開発環境（APP_ENV が「local」）でだけ選べます。',

        'front_page_display_label' => 'フロントページの表示',
        'front_page_display_help' => 'サイトのフロントページ（/）に何を表示するかを選びます。テーマのフロントページ・非表示（403）・インストール済みプラグインが提供するページから選べます。変更すると監査ログに記録されます。',
        'front_page_display_theme' => 'テーマのフロントページ',
        'front_page_display_forbidden' => '非表示（403）',

        'settings_updated' => 'フロントページの設定を更新しました。',

        'confirm_title' => '設定を保存',
        'confirm_message' => 'フロントページの設定を保存しますか？',
    ],

];
