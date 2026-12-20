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
    'member_required' => '変更を記録するメンバーを --as で指定してください（メンバー ID またはメールアドレス）。',
    'member_not_found' => '「:identifier」に一致するメンバーがいません。',
    'member_inactive' => 'メンバー「:identifier」は有効ではありません。',
    'not_allowed' => 'メンバー :member にはメディアを編集する権限がありません。',
    'tag_not_found' => '「:tag」というタグはありません。',
    'name_too_long' => 'タグ名は :max 文字までです。',
    'media_not_found' => '「:media」に一致するファイルがメディアライブラリにありません。ID かパス（/storage/media/<file>）で指定してください。',
    'no_media' => 'ファイルを 1 つ以上指定してください。',
    'no_tags' => 'タグはまだありません。',
    'column_id' => 'ID',
    'column_name' => 'タグ',
    'column_count' => 'ファイル数',
    'created' => 'タグ「:tag」を作りました。',
    'renamed' => 'タグ「:from」を「:to」に変えました。',
    'would_delete' => 'タグ「:tag」を消し、:count 件のファイルから外します（ファイルは残ります）。',
    'confirm_delete' => 'タグ「:tag」を消しますか？ :count 件のファイルから外れます（ファイルは残ります）。',
    'cancelled' => '何も変えていません。',
    'deleted' => 'タグ「:tag」を消し、:count 件のファイルから外しました。',
    'would_create' => 'タグ「:tag」を作ります。',
    'would_attach' => '「:tag」を付けます: #:id :name',
    'would_detach' => '「:tag」を外します: #:id :name',
    'attach_summary_dry' => '「:tag」を :changed 件に付けます。:unchanged 件はすでに付いています。',
    'attach_summary' => '「:tag」を :changed 件に付けました。:unchanged 件はすでに付いていました。',
    'detach_summary_dry' => '「:tag」を :changed 件から外します。:unchanged 件には付いていません。',
    'detach_summary' => '「:tag」を :changed 件から外しました。:unchanged 件には付いていませんでした。',
];
