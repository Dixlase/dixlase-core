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
    'actor_required' => '--as で、操作するメンバーを指定してください（ID、メールアドレス、アカウント名）。',
    'actor_not_found' => '「:identifier」に当たる有効なメンバーがいません。',
    'not_allowed' => ':member はフロントページを変えられません。',
    'unreadable' => '「:path」を読めません。',
    'none' => 'フロントページはまだありません。dls:front:create で作ってください。',
    'exists' => 'フロントページはもうあります。dls:front:update で変えてください。',
    'content_required' => '--content-file で新しい本文を渡してください（パスか、標準入力なら -）。',
    'pending_file_changes' => 'フロントページのファイルが、管理画面の外で変わっています。先に公開するか取り消してください（dls:content:publish-files）。',
    'created' => 'フロントページを作りました（:lang）。',
    'updated' => 'フロントページを更新しました。',
];
