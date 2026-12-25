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
 */

return [
    'heading' => 'アップデート管理',
    'description' => 'コア・プラグイン・テーマのアップデート状況を確認し、選択して一括適用します。',

    // 共通
    'check_now' => 'いますぐ確認',
    'apply_selected' => '選択を更新',
    'apply_one' => '更新',
    'select_all' => 'すべて選択',
    'last_checked_at' => '最終チェック: :date',
    'never_checked' => '未チェック',
    'no_updates' => 'すべて最新です。',
    'all_up_to_date' => 'インストール済みの拡張機能はすべて最新バージョンです。',

    // セクション見出し
    'core' => [
        'heading' => 'コア',
        'label' => 'Dixlase コア',
        'current_version' => '現在のバージョン: v:version',
        'update_available' => '更新あり',
        'up_to_date' => 'コアは最新です。',
        'release_notes_link' => 'リリースノートを GitHub で見る',
        'update_button' => 'コアをアップデート',
        'update_started' => 'コアの v:version へのアップグレードを開始しました。完了までおよそ 1〜2 分かかります。このページを再読込すると結果を確認できます。',
        'no_update_to_apply' => '現在、コアのアップデートはありません。',
        'exec_disabled' => 'このサーバでは PHP の exec() が無効化されているため、Web UI からコアのアップグレードを開始できません。下記の CLI コマンドを使用してください。',
        'php_cli_not_found' => 'このサーバ上で CLI 版の php バイナリを特定できなかったため、Web UI からコアのアップグレードを開始できません。下記の CLI コマンドを使用してください。',
        'update_failed_heading' => '前回のコアアップグレードに失敗しました',
        'in_progress_title' => 'コアアップデート実行中',
        'in_progress_message' => 'v:version へアップグレード中です。完了次第、管理画面が再び利用可能になります。',
        'already_in_progress' => 'コアのアップデートまたはロールバックが既に実行中です。完了してから新しい操作を開始してください。',
        'in_progress_elapsed' => '経過時間: :min 分 :sec 秒',
        'in_progress_refresh_note' => 'このページは 10 秒ごとに自動更新されます。',
        'cli_alternative_heading' => 'ターミナルから実行する場合',
        'cli_alternative_intro' => 'Web UI からアップグレードを実行できない場合、または手動で実行・出力を確認したい場合は、下記のコマンドをコピーしてサーバ上で実行してください。',
        'cli_required' => 'コアのアップグレードは、リクエスト処理中に動作中のアプリを置き換えないようターミナルから実行する必要があります。下記コマンドをコピーしてサーバ上で実行してください。',
        'cli_where' => 'サイトのフォルダ（artisan があるフォルダ）で実行してください。',
        'cli_where_docker' => 'Docker インストーラーのフォルダ（docker-compose.yml があるフォルダ）で実行してください。',
        'cli_followups' => 'リリースには PHP の依存パッケージとビルド済みのアセットが含まれているため、更新後にインストールするものはありません。PHP の opcache で validate_timestamps=0 にしている場合は、完了後に PHP-FPM を再読み込みしてください。',
        'execute_not_implemented' => 'コアの更新検知は有効化されましたが、Web UI からのアップグレード実行は別途実装中です。当面は上記の CLI コマンドを使用してください。',
        'not_implemented' => 'コア本体のアップデート機能は別タスクで準備中です。利用可能になり次第、ここに表示されます。',
        'rollback' => [
            'heading' => '直前のアップデートをロールバック',
            'description' => 'コアを v:version（直前のアップデート前に取得した状態）へ復元します。',
            'button' => 'コアをロールバック',
            'confirm_title' => 'コアをロールバックしますか？',
            'confirm_message' => 'コアを v:from から v:to へ復元します（直前のアップデート前に取得したソースツリーとビルド済みアセット）。バックグラウンドで実行され約1分かかります。完了後、このページを再読み込みして結果をご確認ください。',
            'confirm_note' => 'このアップデートで加わったスキーマ変更のみ巻き戻します（更新後に作成されたデータは保持）。データ移行も元に戻す必要がある場合は、バックアップ画面から DB バックアップを復元してください。',
            'started' => 'コアのロールバックを開始しました。バックグラウンドで実行されます。完了後、このページを再読み込みして結果をご確認ください。',
            'none_to_apply' => 'ロールバック可能なコアの復元点がありません。',
            'in_progress_title' => 'コアロールバック実行中',
            'in_progress_message' => 'v:version へロールバック中です。完了次第、管理画面が再び利用可能になります。',
        ],
    ],
    'plugins' => [
        'heading' => 'プラグイン',
        'count' => ':count 件のアップデートが利用可能',
        'none' => 'プラグインのアップデートはありません。',
    ],
    'themes' => [
        'heading' => 'テーマ',
        'count' => ':count 件のアップデートが利用可能',
        'none' => 'テーマのアップデートはありません。',
    ],

    // テーブルヘッダ
    'table' => [
        'name' => '名前',
        'current' => '現在',
        'available' => '利用可能',
        'action' => '操作',
    ],

    // フラッシュメッセージ
    'messages' => [
        'check_done' => 'アップデートチェックを完了しました。',
        'check_done_with_updates' => 'アップデートチェックを完了しました。:count 件のアップデートがあります。',
        'check_failed' => 'アップデートチェックに失敗しました: :error',
        'no_selection' => '更新対象が選択されていません。',
        'apply_summary' => ':total 件中 :succeeded 件成功 / :failed 件失敗',
        'backup_failed' => '更新前のバックアップに失敗したため、アップデートを中止しました。エラー: :error',
        'update_started' => 'アップデートを開始しました。完了するまでこのページは自動で再読み込みされます。',
        'already_in_progress' => 'プラグイン／テーマの一括アップデートが既に実行中です。完了してから新しい操作を開始してください。',
        'core_update_complete' => 'コアのアップデートが完了しました: v:from → v:to',
        'core_rollback_complete' => 'コアのロールバックが完了しました: v:from → v:to',
        'core_rollback_failed' => 'コアの v:to へのロールバックに失敗したため、v:from のまま維持しました。エラー: :error（詳細は :log）',
        'core_rollback_failed_unrecovered' => 'コアの v:to へのロールバックに失敗し、自動復旧も完了しませんでした。エラー: :error。サイトを使う前に :log の復旧手順を確認してください。',
        'update_complete_frame' => ':subjectをアップデートしました。',
        'update_complete_plugins' => 'プラグイン:names',
        'update_complete_themes' => 'テーマ:names',
        'update_complete_join' => '・',
        'update_complete_rollback_hint' => '問題が発生した場合は、:linksからロールバックできます。',
        'rollback_hint_plugin_detail' => 'プラグイン詳細',
        'rollback_hint_plugin_master' => 'プラグインマスター',
        'rollback_hint_theme_detail' => 'テーマ詳細',
        'rollback_hint_theme_master' => 'テーママスター',
    ],

    // デタッチ実行中のプラグイン／テーマ更新を待つポーリング用プレースホルダ
    'extension_in_progress' => [
        'title' => 'アップデートを実行中...',
        'message' => ':count 件のアップデートを適用しています。テーマのアップデートはフロントエンドアセットを再ビルドするため、数分かかることがあります。',
    ],

    // 更新前のバックアップ推奨
    'backup' => [
        'recommendation_title' => 'アップデート前にバックアップを取ることを推奨します',
        'recommendation_body' => 'アップデートが途中で失敗すると、ファイルや DB スキーマが不整合な状態で残ることがあります。先にバックアップを取っておくと、問題が起きたときにバックアップ管理画面から復元できます。',
        'recommendation_link' => 'バックアップ管理画面を開く',
        'transient_error_note' => 'アップデート中は、一時的に 503 や 500 のエラー画面が表示されることがあります。その場合は 1〜2 分待ってから、ブラウザでページを再読み込みしてください。',
        'checkbox_label' => '先にバックアップを取る',
    ],

    // バージョン ドリフト バナー(VersionDriftService)。リポジトリ root の
    // VERSION ファイルと帳簿 currentVersion() の値が一致しない場合に表示。
    // 通常は `dls:core:update` ではなく `git` でチェックアウトを進めた場合に発生。
    'drift' => [
        'title' => '帳簿と on-disk コードの間にバージョン ドリフトが検出されました',
        'body' => 'core_version_history 帳簿は現在のバージョンを v:ledger と記録していますが、on-disk の VERSION ファイルは v:on_disk と記載しています。下記の「利用可能なアップデート」は帳簿を基準に算出されるため、両者が一致するまで内容が誤解を招く可能性があります。',
        'kind_ahead' => 'on-disk のコードは帳簿より新しい状態です。通常、`dls:core:update` ではなく git でチェックアウトを進めたため履歴行が記録されなかったことが原因です。on-disk より古いバージョンを「利用可能なアップデート」として適用しようとするとダウングレードになり、CoreUpdater が拒否します。安全のためまず帳簿を reconcile してください。',
        'kind_behind' => 'on-disk のコードは帳簿より古い状態です。これは通常起こらず、後始末が済んでいないロールバックや、VERSION ファイルの手動書き換えで発生することがあります。この状態でアップデートを適用しても、UI が示す内容通りに動作しない可能性があります。',
        'fix_instruction' => '帳簿を on-disk の VERSION に合わせるには以下を実行してください:',
        'fix_instruction_behind' => 'この場合は帳簿のほうが新しいため、原因が分かるまで帳簿に書き込むべきではありません。次のコマンドは、見つけた内容を報告して、書き込まずに終わります:',
    ],

    // コア更新確認モーダルで「先にバックアップを取る」チェックボックス
    // の下に表示する控えめな補足。自動バックアップに何が含まれるかを
    // バックアップ管理画面を別途開かずに把握できるようにする。
    'core_confirm_backup_note' => 'バックアップに含まれる項目: データベース + コアソース + テーマ。',

    // 確認モーダル (一括適用)
    'confirm' => [
        'title' => 'アップデートを実行',
        'message' => '選択された :count 件のアップデートを順次適用します。よろしいですか？',
    ],

    // 「今すぐ確認」リクエスト中に表示する実行中モーダル
    'checking' => [
        'title' => 'アップデートを確認中...',
        'message' => 'アップデートソースに問い合わせています。このページを閉じないでください。',
    ],

    // 実行中モーダル（一括適用リクエストが処理中で、ページがまだリダイレクト
    // していない間に表示される。各行の個別「更新」ボタンの経路もこの同じ
    // モーダルを開き、一括適用と同じ in-flight UX になる）
    'in_progress' => [
        'title' => 'アップデートの準備中…',
        'backup_phase' => 'アップデート前のバックアップを取得しています…',
        'starting_phase' => 'アップデートを開始しています…',
        'description_line1' => 'このページを閉じないでください。',
        'description_line2' => 'しばらくお待ちください。',
    ],

    // 確認モーダル (各行の個別「更新」ボタン)
    'single_confirm' => [
        'title' => 'アップデートを実行',
        'message' => ':name をアップデートしますか？',
    ],

    // 確認モーダル (コアの「更新」ボタン — single_confirm と分けて、
    // v:current → v:available のバージョン遷移を明示できるように
    // メッセージを別に持つ)
    'core_confirm' => [
        'title' => 'コアをアップデート',
        'message' => 'コアを v:current から v:available にアップデートします。よろしいですか？',
    ],

    // リリースノート（GitHub Releases の body を Markdown として
    // 各更新項目の下に展開表示する）
    'release_notes' => [
        'heading' => 'リリースノート',
        'show' => 'リリースノートを表示',
        'hide' => 'リリースノートを隠す',
        'empty' => 'このリリースにはリリースノートが添付されていません。',
    ],

    // 前回のアップデートに失敗したプラグイン/テーマ行に表示するバッジ
    // （詳細な失敗理由はバッジの title ツールチップに表示）。
    'failure' => [
        'previous_failure' => '前回の更新に失敗しました（:date）',
    ],
];
