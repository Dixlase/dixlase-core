<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc.
 * Website: https://exc-d.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 */

return [
    'heading' => 'バックアップ',
    'description' => 'データベース、メディア、プライベートコンテンツ、カスタマイズのバックアップを管理します。手動でのバックアップ作成、既存バックアップからの復元、アーカイブのダウンロードができます。',

    // 新規作成
    'create_button' => '新規バックアップ',
    'create_modal' => [
        'title' => '新規バックアップ作成',
        'message' => 'バックアップに含める対象を選択してください。',
        'targets_label' => 'バックアップ対象',
        'retention_label' => '保持期間（日）',
        'retention_help' => 'この期間が過ぎたバックアップは自動クリーンアップの対象になります。空欄で無期限に保持。',
        'confirm_label' => '作成',
        'cancel_label' => 'キャンセル',
    ],

    // Backup running in the background (#1323)
    'run' => [
        'title' => 'バックアップを作成しています',
        'message' => 'このページを離れてもかまいません。終わるまで、一覧は自動で再読み込みされます。',
        'already_running' => 'バックアップはすでに作成中です。終わるまでお待ちください。',
        'lost' => '処理が結果を残さずに止まりました。storage/logs/backup.log を確認してください。',
    ],

    // 復元
    'restore_modal' => [
        'title' => 'バックアップから復元',
        'message' => '現在の状態をバックアップの内容で上書きします。復元前に現在の状態のセーフティスナップショットが自動的に取得されます。続行しますか？',
        'confirm_label' => '復元',
        'cancel_label' => 'キャンセル',
        'unverified_message' => 'このバックアップの署名を確かめられません。:reason 出どころが分かっている場合に限って復元してください。このまま復元すると、監査ログに残ります。続けますか？',
        'unverified_confirm_label' => 'このまま復元',
        'version_warning' => '注意: このバックアップは Dixlase v:backup で取ったもので、このサイトは v:site で動いています。データベースとコアソースの片方しか入っていないため、復元すると両者のバージョンが合わなくなり、サイトが正しく動かなくなることがあります。アップデートを取り消すときは、両方が入ったバックアップを使ってください。',
    ],

    // 削除
    'delete_modal' => [
        'title' => 'バックアップを削除',
        'message' => 'このバックアップファイルを完全に削除します。この操作は元に戻せません。',
        'confirm_label' => '削除',
        'cancel_label' => 'キャンセル',
    ],

    // テーブル
    'table' => [
        'caption' => 'バックアップ一覧',
        'created_at' => '作成日時',
        'type' => 'タイプ',
        'targets' => '対象',
        'size' => 'サイズ',
        'status' => 'ステータス',
        'signature' => '署名',
        'hash' => 'ハッシュ',
        'actions' => '操作',
        'path' => '保存先パス',
        'file_name' => 'ファイル名',
        'no_records' => 'まだバックアップは作成されていません。',
    ],

    // 対象
    'targets' => [
        'database' => 'データベース',
        'media' => 'メディア',
        'private' => 'プライベート',
        'custom' => 'カスタム',
        'logs' => 'ログ',
        'core_source' => 'コアソース',
        'plugins_all' => 'プラグイン',
        'themes_all' => 'テーマ',
    ],

    // 更新／復元フローが自動取得するバックアップに付ける自動メモ。
    // あとから手動で編集できる。
    'auto_note' => [
        'pre_extension_update' => 'アップデート前のバックアップ: :names。このアップデートを取り消して元の状態に戻す場合は、このバックアップから復元してください。',
        'pre_core_update' => 'コアのアップデート前のバックアップ (v:current → v:available)。このアップデートを取り消して元の状態に戻す場合は、このバックアップから復元してください。',
        'core_update_db' => 'コアアップデート適用前のデータベーススナップショット (v:current → v:version)',
        'pre_restore' => 'バックアップ #:id の復元前に自動取得した安全スナップショット。直前の復元を取り消して元の状態に戻す場合は、このバックアップから復元してください。',
    ],

    // タイプ
    'types' => [
        'full' => 'フル',
        'database' => 'データベースのみ',
        'files' => 'ファイルのみ',
    ],

    // ステータス
    'statuses' => [
        'completed' => '完了',
        'failed' => '失敗',
        'expired' => '期限切れ',
        'deleted' => '削除済み',
    ],

    // Short labels of the signature states, for the list (#1320)
    'signature_labels' => [
        'valid' => '署名あり',
        'unsigned' => '署名なし',
        'invalid' => '不一致',
        'key_unavailable' => '鍵なし',
        'not_checked' => '未確認',
    ],

    // アクションボタン
    'actions' => [
        'detail' => '詳細',
        'download' => 'ダウンロード',
        'restore' => '復元',
        'delete' => '削除',
    ],

    // 詳細画面（メタデータ + 編集可能なメモ）
    // Signature of a backup archive (#635)
    'signature_statuses' => [
        'valid' => 'このサイトの整合性の鍵で署名されていて、署名が一致します。',
        'unsigned' => '署名がありません。このサイトに整合性の鍵が無かったころに取られたか、別の手段で作られたバックアップです。',
        'invalid' => '署名がこのバックアップと一致しません。',
        'key_unavailable' => 'このサイトにもう無い版の整合性の鍵で署名されています。',
        'not_checked' => 'このサイトには整合性の鍵が無いので、確かめていません。',
    ],

    'detail' => [
        'heading' => 'バックアップの詳細',
        'back' => 'バックアップ一覧へ戻る',
        'created_at' => '作成日時',
        'status' => 'ステータス',
        'targets' => '対象',
        'size' => 'サイズ',
        'file_name' => 'ファイル名',
        'path' => '保存先パス',
        'hash' => 'ハッシュ',
        'signature' => '署名',
        'retention' => '保持期限',
        'retention_none' => '無期限で保持',
        'core_version' => 'Dixlase のバージョン',
        'duration' => '所要時間',
        'file_missing' => 'このバックアップのアーカイブファイルはディスク上に存在しません。',
        'note_label' => 'メモ',
        'note_help' => 'このバックアップ用の自由記述メモです。更新時に取得したバックアップには自動でメモが入ります。ここで編集できます。',
        'note_placeholder' => '例: トップページ編集前の手動バックアップ',
        'note_save' => 'メモを保存',
    ],

    // フラッシュメッセージ
    'flash' => [
        'create_success' => 'バックアップを作成しました（:size、:duration 秒）。',
        'create_failed' => 'バックアップの作成に失敗しました: :error',
        'delete_success' => 'バックアップを削除しました。',
        'delete_failed' => 'バックアップの削除に失敗しました。',
        'download_failed' => 'バックアップファイルが見つかりません。',
        'restore_success' => '復元が完了しました（:duration 秒）。セーフティスナップショットが自動取得されています。',
        'restore_failed' => '復元に失敗しました: :error',
        'restore_unavailable' => 'このバックアップは復元できません。',
        'restore_dependency_started' => 'この復元は依存関係を巻き戻すため、対応する依存関係を再取得する間、サイトは一時的にメンテナンスモードになります。完了すると自動的にページが戻ります。',
        'restore_code_started' => 'この復元はサイトのコード(コア・プラグイン・テーマ)を置き換えるため、バックグラウンドで実行し、完了するまでサイトはメンテナンスモードになります。完了すると自動的にページが戻ります。',
        'restore_exec_disabled' => 'この復元はバックグラウンド実行が必要ですが、このサーバーでは PHP の exec() が無効です。CLI から復元してください。',
        'restore_php_cli_not_found' => 'この復元には PHP CLI バイナリが必要ですが、このサーバーでは見つかりませんでした。CLI から復元してください。',
        'note_updated' => 'バックアップのメモを更新しました。',
    ],

    // バリデーション
    'validation' => [
        'targets_required' => 'バックアップ対象を1つ以上選択してください。',
        'target_invalid' => '選択したバックアップ対象が無効です。',
        'retention_invalid' => '保持期間は1〜3650日の整数で指定してください。',
    ],
];
