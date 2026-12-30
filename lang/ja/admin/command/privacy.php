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
    'actor_required' => '--as で、操作する特権管理者を指定してください（ID、メールアドレス、アカウント名）。',
    'actor_not_found' => '「:identifier」に当たる有効なメンバーがいません。',
    'super_admin_only' => '個人データの書き出しと削除は、特権管理者だけができます。',
    'invalid_scope' => '範囲「:scope」はありません。site か network にしてください。',
    'invalid_mode' => '--mode は anonymize、soft_delete、hard_delete のどれかにしてください（指定: 「:mode」）。',
    'member_not_found' => '「:identifier」に当たるメンバーがいません。',
    'invalid_output' => '「:path」に ZIP を書き込めません。',
    'exported' => 'メンバー #:id の個人データを :path に書き出しました。',
    'about_to_erase' => 'メンバー #:id（:email）の個人データを消します。方法: :mode、範囲: :scope。元に戻せません。',
    'confirm_erase' => '消しますか？',
    'cancelled' => '取りやめました。何も消していません。',
    'not_recorded' => '削除を監査ログに記録できなかったので、何も消していません。',
    'col_provider' => 'プロバイダー',
    'col_deleted' => '削除',
    'col_anonymized' => '匿名化',
    'col_errors' => 'エラー',
    'erased' => 'メンバー #:id の個人データを消しました。',
    'erased_with_errors' => 'エラーを返したプロバイダーがあります。上の表を確かめてください。',
];
