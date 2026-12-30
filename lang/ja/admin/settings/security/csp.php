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
    'heading' => 'コンテンツセキュリティポリシー',
    'title' => 'コンテンツセキュリティポリシー（CSP）',
    'description' => 'CSPはブラウザに対してどのリソースを読み込み・実行してよいかを指示するセキュリティ機能です。XSS攻撃や不正なスクリプト実行を防ぎます。',
    'enabled' => 'CSPを有効にする',
    'enabled_help' => 'Content-Security-Policyヘッダーをレスポンスに付与します。',
    'mode' => 'CSPモード',
    'mode_help' => 'サイトのセキュリティレベルと開発のしやすさのバランスを選択してください。',
    'recommended' => '推奨',
    'mode_development' => '開発モード',
    'mode_development_desc' => 'プラグイン・テーマ開発時に最適。すべてのスクリプトが動作し、違反はログに記録されます。',
    'mode_development_feature1' => 'インラインJS・CSS、onclick等すべて許可',
    'mode_development_feature2' => 'Report-Onlyモードで違反を記録',
    'mode_development_feature3' => '開発完了後は標準モードへの移行を推奨',
    'mode_standard' => '標準モード',
    'mode_standard_desc' => '本番環境に推奨。nonce付きインラインのみ許可し、セキュリティと互換性のバランスを取ります。',
    'mode_standard_feature1' => '素の<script>タグはブロック',
    'mode_standard_feature2' => '@dixScript等のヘルパー経由ならOK',
    'mode_standard_feature3' => 'ほとんどのプラグイン・テーマが動作',
    'mode_standard_feature4' => 'unsafe-evalを限定的に許可（Alpine.js使用のため）。',
    'mode_strict' => '厳格モード',
    'mode_strict_desc' => '最高レベルのセキュリティ。インラインスクリプトを一切許可しません。',
    'mode_strict_feature1' => 'インラインJS・CSS完全禁止',
    'mode_strict_feature2' => 'CSP Ready プラグイン・テーマのみ動作',
    'mode_strict_feature3' => 'requires_inline_js: true のプラグインは有効化不可',
    'coming_soon' => '準備中',
    'log_violations' => '違反をログに記録',
    'log_violations_help' => 'CSP違反をログファイル（csp_violations.log）に記録します。',
    'exclude_dev_tools' => '開発ツールの違反を除外',
    'exclude_dev_tools_help' => 'Vite開発サーバー、Windsurf/MCPブラウザプレビュー等の開発ツールによるCSP違反をログから除外します。',
    'embed_services' => '埋め込みのサービス',
    'embed_services_help' => '外部の埋め込みが必要とするホストを許可します。「埋め込んだページだけ」のサービスは、HTML にその埋め込みコードがあるページでだけ許可し、ほかのページでは許可しません。',
    'embed_scope_page' => '埋め込んだページだけ',
    'embed_scope_site' => 'すべてのページ',
    'embed_service_youtube' => 'YouTube の動画の埋め込み',
    'embed_service_youtube_help' => 'YouTube の「共有 → 埋め込む」で出るプレーヤー（www.youtube.com/embed）と、エディターの埋め込みボタンで入れた動画（www.youtube-nocookie.com で再生）。',
    'embed_service_x' => 'X（Twitter）のポストの埋め込み',
    'embed_service_x_help' => 'X が出す埋め込みコード（blockquote と platform.twitter.com/widgets.js）を使うとき。エディターの埋め込みボタンで入れたポストはリンクカードで表示するので、不要です。',
    'embed_service_google_maps_api' => 'Google Maps JavaScript API',
    'embed_service_google_maps_api_help' => 'API キーを使い、スクリプトで描く地図（maps.googleapis.com/maps/api/js）。',
    'embed_service_google_maps' => 'Google マップの埋め込み（iframe）',
    'embed_service_google_maps_help' => 'Google マップの「共有 → 地図を埋め込む」で出る iframe（www.google.com/maps/embed）。',
    'embed_service_google_docs' => 'Google カレンダー・フォーム・ドキュメント・スライドの埋め込み（iframe）',
    'embed_service_google_docs_help' => 'Google カレンダー、フォーム、ドキュメント、スライドが出す埋め込み用の iframe（calendar.google.com、docs.google.com）。',
    'embed_service_instagram' => 'Instagram の投稿の埋め込み',
    'embed_service_instagram_help' => 'Instagram が出す埋め込みコード（blockquote と www.instagram.com/embed.js）。貼り付けたスクリプトには nonce がないので、厳格モードでは動かず、投稿はただの引用として表示されます。',
    'embed_service_facebook_page' => 'Facebook のページプラグイン',
    'embed_service_facebook_page_help' => 'ページプラグインの SDK 版（connect.facebook.net）と iframe 版（www.facebook.com/plugins/page.php）。SDK の貼り付けたスクリプトには nonce がないので、厳格モードで表示できるのは iframe 版だけです。',
    'embed_service_google_fonts' => 'Google Fonts',
    'embed_service_google_fonts_help' => 'fonts.googleapis.com から読む書体。書体はふつう CSS から読まれ、ページからは判断できないので、すべてのページで許可します。',
    'trusted_domains' => '信頼済みドメイン',
    'config_trusted_domains_label' => 'デフォルト信頼済みドメイン（コンフィグ定義）',
    'trusted_domains_help' => '外部リソースの読み込みを許可するドメインを1行に1つずつ入力してください。プラグインやテーマが必要とする外部CDN等を追加できます。スキーム（https://）は省略可能です。',
    'trusted_domains_placeholder' => 'https://cdn.example.com
https://fonts.googleapis.com
https://api.example.com',
    'denied_domains' => '拒否ドメイン',
    'denied_domains_help' => '外部リソースの読み込みを<strong>常にブロック</strong>するドメインを1行に1つずつ入力してください。<br>プラグインやテーマがこれらのドメインを使用しようとしても、CSPによりブロックされます。<br>ワイルドカード（例: <code>*.example.com</code>）も使用できます。',
    'denied_domains_placeholder' => 'google-analytics.com
*.doubleclick.net
tracking.example.com',
    'blocklist_check_title' => 'ブロックリスト照合',
    'blocklist_check_description' => 'プラグイン・テーマのインストール・有効化時に、外部ドメインが既知の危険なドメインリストに含まれていないかチェックします。',
    'blocklist_check_enabled' => 'ブロックリスト照合を有効にする',
    'blocklist_action_label' => '検出時のアクション:',
    'blocklist_action_warn' => '警告のみ',
    'blocklist_action_warn_desc' => '（警告を表示するが、インストール・有効化は許可）',
    'blocklist_action_block' => 'ブロック',
    'blocklist_action_block_desc' => '（インストール・有効化を拒否）',
    'blocklist_check_categories' => '照合するカテゴリ:',
    'blocklist_sources_show' => '取得先URLを表示',
    'blocklist_warning_title' => '危険なドメインが検出されました',
    'blocklist_warning_message' => 'この拡張機能は以下の危険なドメインを使用しています:',
    'blocklist_blocked_title' => 'インストールがブロックされました',
    'blocklist_blocked_message' => 'この拡張機能は危険なドメインを使用しているため、インストールできません:',
    'custom_directives' => 'カスタムディレクティブ',
    'custom_directives_help' => '高度な設定が必要な場合、JSON形式でカスタムディレクティブを指定できます。',
    'custom_directives_placeholder' => '{"script-src": ["https://example.com"], "connect-src": ["https://api.example.com"]}',
    'custom_directives_mode_form' => 'フォーム入力',
    'custom_directives_mode_json' => 'JSON入力',
    'custom_directives_mode_form_desc' => 'ディレクティブごとに許可ドメインを入力します。',
    'custom_directives_mode_json_desc' => 'すべてのディレクティブをJSON形式で指定します。',
    'custom_directives_advanced' => '高度な設定',
    'directive_script_src' => 'script-src',
    'directive_style_src' => 'style-src',
    'directive_img_src' => 'img-src',
    'directive_connect_src' => 'connect-src',
    'directive_font_src' => 'font-src',
    'directive_frame_src' => 'frame-src',
    'directive_placeholder' => 'https://example.com（1行に1つ）',
    'directive_help' => 'このディレクティブで許可するドメインを1行に1つずつ入力してください。スキーム（https://）は省略可能です。',
    'what_is_csp' => 'CSPとは？',
    'what_is_csp_description' => 'Content Security Policy（CSP）は、Webページで実行できるスクリプトや読み込めるリソースを制限するセキュリティ機能です。これにより、XSS（クロスサイトスクリプティング）攻撃やデータ漏洩のリスクを大幅に軽減できます。',
    'nonce_explanation' => 'Dixlaseはnonce（使い捨てトークン）方式を採用しており、許可されたインラインスクリプトのみが実行されます。',
    'badge_csp_ready' => 'CSP Ready',
    'badge_inline_required' => 'Inline JS Required',
    'badge_csp_ready_tooltip' => 'このプラグインはCSPに完全対応しています',
    'badge_inline_required_tooltip' => 'このプラグインはインラインJSを必要とします。厳格モードでは使用できません。',
    // 'strict_mode_blocked' => '厳格モードでは有効化できません', // 初期バージョンでは未実装
    // 'strict_mode_blocked_reason' => 'このプラグインはインラインJSを必要とするため、CSP厳格モードでは有効化できません。',
    'development_mode_warning' => 'CSP開発モードはすべてのスクリプトを許可するため、セキュリティリスクがあります。本番環境では標準モードの使用を推奨します。',
    'settings_updated' => 'CSP設定が更新されました。',

    // 確認モーダル
    'confirmation_modal_title' => 'CSP設定の確認',
    'confirmation_modal_message' => 'CSP設定を変更しました。<br><br>画面が正常に表示されていれば<strong>「この設定を使う」</strong>ボタンを押してください。<br><br><strong class="text-red-600 dark:text-red-400">:seconds秒後に自動的に元の設定に戻ります。</strong>',
    'confirmation_modal_confirm' => 'この設定を使う',
    'confirmation_modal_cancel' => '元に戻す',
    'settings_confirmed' => 'CSP設定が確定されました。',
    'settings_rolled_back' => 'CSP設定を元に戻しました。',
    'no_previous_settings' => '前回の設定が見つかりません。',
    'rollback_warning' => '設定を確認しないと:seconds秒後に自動的に元の設定に戻ります。',

    // セーフモード
    'safe_mode_banner_title' => '⚠️ CSPセーフモードが有効です',
    'safe_mode_banner_message' => 'CSPが無効化されています。セキュリティリスクがあるため、設定完了後は必ずセーフモードを解除してください。',
    'safe_mode_go_to_settings' => 'CSP設定へ',
    'safe_mode_disable' => 'セーフモード解除',
    'safe_mode_disabled' => 'CSPセーフモードを解除しました。',
    'safe_mode_admin_only' => 'CSPセーフモードは管理者のみ使用できます。',
];
