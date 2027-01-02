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
    'active_theme_cannot_uninstall' => '有効化中のテーマはアンインストールできません。',
    'default_theme_cannot_uninstall' => 'デフォルトテーマはアンインストールできません。',
    'theme_deletion_failed' => 'テーマの削除に失敗しました。',
    'theme_deletion_failed_with_reason' => 'テーマの削除に失敗しました: ',
    'theme_installation_failed' => 'テーマのインストールに失敗しました。',
    'theme_install_blocked' => '現在の拡張機能のセキュリティ設定では、このテーマはスキャンの結果「ブロック」となるため、インストールしませんでした。理由はテーマのスキャン結果で確認できます。',
    'theme_installation_failed_with_reason' => 'テーマのインストールに失敗しました: ',
    'theme_successfully_deleted' => 'テーマが正常に削除されました。',
    'theme_successfully_installed' => 'テーマが正常にインストールされました。',
    'theme_asset_build_failed' => 'テーマはインストールされましたが、画面用ファイルのビルド(:command)に失敗したため、画面の JavaScript と CSS が無い状態です。npm の出力はログに記録されています。再実行するには: php artisan dls:theme:build :directory',
    'theme_switch_failed' => 'テーマの切り替えに失敗しました。',
    'theme_switch_blocked' => '現在の拡張機能のセキュリティ設定では、このテーマはスキャンの結果「ブロック」となるため、有効にしませんでした。理由はテーマのスキャン結果で確認できます。',
    'theme_switch_failed_with_reason' => 'テーマの切り替えに失敗しました: ',
    'theme_switched' => 'テーマが切り替えられました。',
    'theme_uninstallation_failed' => 'テーマのアンインストールに失敗しました: ',
    'theme_uninstallation_failed_general' => 'テーマのアンインストールに失敗しました。',
    'theme_uninstall_rollback_failed' => 'テーマのデータベースのテーブルを削除できなかったため、テーマをアンインストールしませんでした。テーブル（またはその一部）は残っています。詳しくはログをご覧ください。',
    'theme_uninstalled' => 'テーマをアンインストールしました。',
    'theme_upload_completed_install_from_list' => 'テーマのアップロードが完了しました。一覧からインストールしてください。',
    'theme_upload_failed' => 'テーマのアップロードに失敗しました: ',
    'zip_extraction_failed' => 'ZIPファイルの解凍に失敗しました。',
];
