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
    'title' => '署名の鍵の信頼について確認が必要です',
    'certificate_expired' => '署名の鍵 :key_id の証明書は、:date に not_after の日付を過ぎました。署名には信頼できる時刻がないため、この鍵で署名した拡張機能は引き続き信頼します。新しいリリースは新しい鍵で署名してください。',
    'revocations_stale' => '署名の鍵の失効の一覧を最後に取得したのは :date で、:days 日より前です。それ以降に取り下げられた鍵を、このサイトは知らない可能性があります。鍵を配るサービスに届くこと、dls:signing:revocations が動いていることを確かめてください。',
];
