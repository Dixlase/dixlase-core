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
 *       Dixlase Plugin and Theme Exception (see LICENSE-EXCEPTIONS for
 *       full exception terms); or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *       (see LICENSE-COMMERCIAL, or contact info@dixlase.org).
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the AGPL terms above.
 */

return [
    '{{--
Shared revision diff component.

Properties:
- $revision: revision model (creator relation eager loaded)
- $typeLabels: array<string, string> — translated labels for type
- $diffs: array<string, list<array{status: string, left: ?string, right: ?string}>>
    the output of RevisionDiffPresenter::buildSideBySide(), keyed by field name
- $metaDiffs: array<string, array{old: mixed, new: mixed}> — meta field differences
- $hasChanges: bool
- $backRoute: string — URL back to the list page
- $restoreRouteName: string — route name of the restore action
- $noteRouteName: string — route name of the note update
- $protectRouteName: string — route name of the protection toggle
- $canProtect: bool — whether the current member may toggle protection (default true).
  Pass false when protection requires a stricter role than the screen itself.
- $parentParams: array — parent parameters prepended to the routes
- $translationPrefix: string — translation key prefix
--}}' => '{{--
共通リビジョン差分表示コンポーネント。

プロパティ:
- $revision: リビジョンモデル（creator リレーションを eager load 済み）
- $typeLabels: array<string, string> — type の翻訳ラベル
- $diffs: array<string, list<array{status: string, left: ?string, right: ?string}>>
    RevisionDiffPresenter::buildSideBySide() の出力をフィールド名キーで
- $metaDiffs: array<string, array{old: mixed, new: mixed}> — メタフィールド差分
- $hasChanges: bool
- $backRoute: string — 一覧ページへの戻り URL
- $restoreRouteName: string — 復元アクションのルート名
- $noteRouteName: string — メモ更新のルート名
- $protectRouteName: string — 保護トグルのルート名
- $canProtect: bool — whether the current member may toggle protection (default true).
  Pass false when protection requires a stricter role than the screen itself.
- $parentParams: array — ルートに prepend する親パラメータ
- $translationPrefix: string — 翻訳キープレフィックス
--}}',

    // ----- metadata (underscore-prefixed; ignored as translation entries) -----
    '_review_status' => [
        '{{--
Shared revision diff component.

Properties:
- $revision: revision model (creator relation eager loaded)
- $typeLabels: array<string, string> — translated labels for type
- $diffs: array<string, list<array{status: string, left: ?string, right: ?string}>>
    the output of RevisionDiffPresenter::buildSideBySide(), keyed by field name
- $metaDiffs: array<string, array{old: mixed, new: mixed}> — meta field differences
- $hasChanges: bool
- $backRoute: string — URL back to the list page
- $restoreRouteName: string — route name of the restore action
- $noteRouteName: string — route name of the note update
- $protectRouteName: string — route name of the protection toggle
- $canProtect: bool — whether the current member may toggle protection (default true).
  Pass false when protection requires a stricter role than the screen itself.
- $parentParams: array — parent parameters prepended to the routes
- $translationPrefix: string — translation key prefix
--}}' => 'human',
    ],
];
