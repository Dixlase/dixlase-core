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
    'types' => [
        'text' => 'Text',
        'textarea' => 'Multi-line text',
        'number' => 'Number',
        'toggle' => 'On / off',
        'select' => 'Select box',
        'radio' => 'Radio buttons',
        'checkboxes' => 'Checkboxes',
        'date' => 'Date',
        'datetime' => 'Date and time',
        'url' => 'URL',
        'image' => 'Image',
        'video' => 'Video',
        'document' => 'Document',
    ],
    'media' => [
        'choose' => [
            'image' => 'Choose an image',
            'video' => 'Choose a video',
            'document' => 'Choose a document',
        ],
        'not_found' => 'This media item no longer exists. Choose another.',
        'wrong_kind' => [
            'image' => 'Choose an image.',
            'video' => 'Choose a video.',
            'document' => 'Choose a document (PDF, Word or text).',
        ],
    ],
    'select_placeholder' => 'Choose…',
    'radio_none' => 'None',
    'stale_choice' => 'The saved value ":value" is no longer one of the choices. Choose again.',
];
