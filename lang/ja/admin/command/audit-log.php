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
    'invalid_date' => ':option の「:value」は日付（YYYY-MM-DD）ではありません。',
    'invalid_format' => '形式「:format」はありません。csv か json にしてください。',
    'invalid_output' => '「:path」に書き込めません。',
    'none' => '当てはまる監査ログはありません。',
    'more' => ':total 件のうち :shown 件を表示しています。もっと見るには --limit を使ってください。',
    'col_time' => '日時',
    'col_action' => '操作',
    'col_severity' => '重要度',
    'col_actor' => '操作した人',
    'col_target' => '対象',
    'exported' => ':count 件を :path に書き出しました。',
    'limit_reached' => ':limit 件で書き出しを止めました。--from、--to などで絞り込んでください。',
];
