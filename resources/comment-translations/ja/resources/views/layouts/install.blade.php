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
    '{{-- Prevent FOUC: dark mode + Alpine.js x-cloak (executed synchronously) --}}' => '{{-- FOUC防止：ダークモード + Alpine.js x-cloak（同期的に実行） --}}',
    '<!-- Main scripts -->' => '<!-- メインスクリプト -->',

    // ----- metadata (underscore-prefixed; ignored as translation entries) -----
    '_review_status' => [
        '<!-- Main scripts -->' => 'human',
        '{{-- Prevent FOUC: dark mode + Alpine.js x-cloak (executed synchronously) --}}' => 'machine',
    ],
];
