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
    'heading' => 'API管理',
    'general_settings' => '基本設定',
    'api_enabled' => 'APIを有効にする',
    'api_enabled_help' => '外部システムからのAPI経由でのアクセスを許可します。オフのあいだは、APIキーを使うリクエストをすべて断ります。ヘルスチェックなどの公開のエンドポイントは、これまでどおり応答します。',
    'default_rate_limit' => 'デフォルトレート制限',
    'rate_limit_help' => 'APIキーごとに個別設定がない場合に適用されるデフォルトのレート制限です。',
    'requests_per_minute' => 'リクエスト/分',
    'update_success' => 'API設定を更新しました。',

    // APIキー管理
    'api_keys' => 'APIキー管理',
    'create_key' => '新規APIキー作成',
    'no_keys' => 'APIキーがありません。「新規APIキー作成」ボタンからキーを作成してください。',
    'key_name' => 'キー名',
    'key_name_placeholder' => '例: 外部システム連携用',
    'key_prefix' => 'キープレフィックス',
    'environment' => '環境',
    'env_live_desc' => '本番環境用',
    'env_test_desc' => 'テスト・開発用',
    'status' => 'ステータス',
    'last_used' => '最終使用',
    'never_used' => '未使用',
    'usage_count' => '使用回数',
    'expired' => '期限切れ',
    'scopes' => '権限スコープ',
    'no_scopes' => 'スコープなし',
    'rate_limit' => 'レート制限',
    'rate_limit_default_value' => 'デフォルト（:count リクエスト/分）',
    'allowed_ips' => '許可IPアドレス',
    'allowed_ips_placeholder' => '例: 192.168.1.1, 10.0.0.0/8',
    'allowed_ips_help' => 'IPアドレスまたはCIDR範囲をカンマ区切りで入力。空欄の場合は全IP許可。',
    'all_ips_allowed' => '全IP許可',
    'expires_at' => '有効期限',
    'expires_at_help' => '空欄の場合は無期限。',
    'no_expiry' => '無期限',
    'description' => '説明',
    'description_placeholder' => 'このAPIキーの用途を記載',
    'key_description' => '説明',
    'key_description_placeholder' => 'このAPIキーの用途を記載',
    'created_at' => '作成日時',
    'generate' => 'キーを生成',
    'regenerate' => '再生成',
    'regenerate_confirm' => 'このAPIキーを再生成しますか？現在のキーは無効になります。',
    'revoke_confirm' => 'このAPIキーを削除しますか？この操作は取り消せません。',
    'revoke_all' => 'すべてのキーを削除',
    'revoke_all_confirm' => 'このサイトのAPIキー :count 件をすべて削除しますか？それらを使う連携はすぐに動かなくなります。この操作は取り消せません。',
    'key_details' => 'APIキー詳細',

    // 成功メッセージ
    'key_generated' => 'APIキーを生成しました。',
    'key_generated_warning' => '重要: このAPIキーは一度だけ表示されます',
    'key_generated_warning_detail' => 'このキーを安全な場所に保存してください。ページを離れると二度と表示できません。',
    'key_regenerated' => 'APIキーを再生成しました。',
    'key_revoked' => 'APIキーを削除しました。',
    'keys_revoked_all' => 'APIキーを :count 件削除しました。',
    'copied_to_clipboard' => 'クリップボードにコピーしました。',
    'keys_while_disabled' => 'APIはオフです。キーの削除はできます。キーの作成と再生成は、APIをオンにしてから行ってください。',
    'invalid_scope' => '存在しない権限スコープです: :input',
    'invalid_allowed_ips' => '次のエントリは有効な IPv4 / IPv6 アドレスまたは CIDR 範囲ではありません: :entries',
];
