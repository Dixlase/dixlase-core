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
    'member_not_found' => '「:identifier」に当たるメンバーがいません。',
    'actor_required' => '--as で、変更を記録するメンバーを指定してください（ID、メールアドレス、アカウント名）。',
    'actor_inactive' => 'メンバー「:identifier」は無効なので、変更できません。',
    'not_allowed' => 'メンバー :member には、この操作の権限がありません。',
    'invalid_role' => 'ロール「:role」はありません。super_admin、admin、editor、contributor、guest のどれかにしてください。',
    'role_required' => '--role でロールを指定してください（super_admin、admin、editor、contributor、guest）。',
    'invalid_status' => '状態「:status」はありません。active か inactive にしてください。',
    'none' => '当てはまるメンバーはいません。',
    'more' => ':total 人のうち :shown 人を表示しています。もっと見るには --limit を使ってください。',
    'col_account' => 'アカウント',
    'col_email' => 'メールアドレス',
    'col_role' => 'ロール',
    'col_status' => '状態',
    'col_field' => '項目',
    'col_value' => '値',
    'col_session' => 'セッション',
    'col_device' => '端末',
    'col_last_activity' => '最後の操作',
    'mail_not_ready' => 'このサイトはまだメールを送れないので、パスワードのリンクを送れません。先にメールの設定をテストするか、--send-password-link を付けずに実行してください。',
    'would_create' => ':account（:email）を :role として追加します。',
    'password_needs_prompt' => 'パスワードは、隠した入力からだけ読みます。ターミナルで実行するか、--send-password-link を使ってください。',
    'password_prompt' => 'パスワード',
    'password_confirmation_prompt' => 'パスワード（もう一度）',
    'created' => 'メンバー #:id（:account）を追加しました。',
    'link_sent' => 'パスワードを設定するリンクを :email に送りました。',
    'link_failed' => 'メンバーは追加しましたが、パスワードを設定するリンクを送れませんでした。',
    'verification_sent' => '確認のメールを :email に送りました。',
    'nothing_to_change' => '変更するものがありません。--display-name、--email、--role、--status、--locale、--description のどれかを指定してください。',
    'change' => ':field: :from -> :to',
    'dry_run' => 'ドライランなので、何も変えていません。',
    'updated' => 'メンバー #:id を更新しました。',
    'initial_admin' => '初期管理者は削除できません。',
    'not_self' => '自分自身は削除できません。',
    'would_delete' => '削除されるのは #:id :account（:email）です。',
    'to_delete' => '#:id :account（:email）を削除します。',
    'confirm_delete' => 'このメンバーを削除しますか？',
    'cancelled' => '取りやめました。',
    'deleted' => 'メンバー #:id を削除しました。',
    'sessions_unavailable' => 'このサイトはメンバーのセッションをデータベースに保存していないので、ここでは一覧も終了もできません。',
    'no_sessions' => 'このメンバーに有効なセッションはありません。',
    'session_not_found' => 'このメンバーに有効なセッション「:session」はありません。',
    'logged_out' => 'メンバー #:id のセッションを :count 件終わらせました。',
];
