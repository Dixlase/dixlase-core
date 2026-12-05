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
    'session_management' => 'セッション管理',
    'session_management_description' => 'セッションの暗号化や有効期間を設定します。',
    'session_encrypt' => 'セッション暗号化',
    'session_encrypt_help' => 'セッションデータを暗号化して保存します。セキュリティが向上しますが、わずかにパフォーマンスが低下する可能性があります。',
    'session_lifetime' => 'デフォルトセッション有効時間',
    'session_lifetime_help' => 'ログイン状態を維持する時間を設定します。この時間を過ぎると自動的にログアウトされます。',
    'recent_auth' => '再認証',
    'recent_auth_description' => 'サイトやメンバーの守りを変える操作の前に、管理画面はパスワードかパスキーで本人であることを確かめます。',
    'recent_auth_minutes' => '確認が有効な時間',
    'recent_auth_minutes_help' => '確認すると、確認したときからこの分数のあいだは、もう一度は聞かれません。:min〜:max 分の範囲で選べます。再認証を無効にすることはできません。',
    'settings_updated' => 'セッション設定を更新しました。',
];
