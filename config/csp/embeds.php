<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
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

/*
|--------------------------------------------------------------------------
| Embed Services
|--------------------------------------------------------------------------
|
| External services a page can embed, each with a switch on the CSP
| settings screen (#1206). A service's hosts are added only while its
| switch is on, and, for a service with the "page" scope, only to the
| responses of pages that embed it.
|
| A page embeds a service when the response HTML contains one of its
| markers (embed code pasted as HTML), or when the code that renders it
| says so with csp_embed_service('<key>').
|
| - setting:   the security setting that holds the switch
| - default:   the switch when it has never been saved
| - scope:     "page" (pages that embed it) or "site" (every page; used
|              when a page cannot tell, as with fonts loaded from CSS)
| - markers:   case-insensitive strings that mark the embed in the HTML
| - directives: directive => hosts added when the service is in use
|
*/

return [
    'youtube' => [
        'setting' => 'csp_embed_youtube',
        'default' => true,
        'scope' => 'page',
        // <iframe src="https://www.youtube.com/embed/..."> pasted from
        // YouTube's "Share → Embed", or the youtube-nocookie.com player the
        // editor's @[youtube](URL) embed renders (#1367)
        'markers' => ['www.youtube.com/embed', 'www.youtube-nocookie.com/embed'],
        'directives' => [
            'frame-src' => ['https://www.youtube.com', 'https://www.youtube-nocookie.com'],
        ],
    ],

    'x' => [
        'setting' => 'csp_embed_x',
        'default' => false,
        'scope' => 'page',
        // <script src="https://platform.twitter.com/widgets.js">
        'markers' => ['platform.twitter.com/widgets.js', 'platform.x.com/widgets.js'],
        'directives' => [
            'script-src' => ['https://platform.twitter.com', 'https://platform.x.com'],
            'frame-src' => ['https://platform.twitter.com', 'https://platform.x.com'],
        ],
    ],

    'google_maps_api' => [
        'setting' => 'csp_embed_google_maps_api',
        'default' => false,
        'scope' => 'page',
        // <script src="https://maps.googleapis.com/maps/api/js?..."> or the
        // inline bootstrap loader, which names the same URL
        'markers' => ['maps.googleapis.com/maps/api/js'],
        'directives' => [
            'script-src' => ['https://maps.googleapis.com'],
            'img-src' => ['https://maps.gstatic.com', 'https://maps.googleapis.com'],
            'connect-src' => ['https://maps.googleapis.com'],
        ],
    ],

    'google_maps' => [
        'setting' => 'csp_embed_google_maps',
        'default' => true,
        'scope' => 'page',
        // <iframe src="https://www.google.com/maps/embed?pb=...">
        'markers' => ['www.google.com/maps/embed'],
        'directives' => [
            'frame-src' => ['https://www.google.com'],
        ],
    ],

    'google_docs' => [
        'setting' => 'csp_embed_google_docs',
        'default' => true,
        'scope' => 'page',
        // The <iframe> Google Calendar ("Integrate calendar"), Forms
        // ("Send → <>"), Docs and Slides ("Publish to the web → Embed")
        // give you (#1368)
        'markers' => [
            'calendar.google.com/calendar/embed',
            'docs.google.com/forms/',
            'docs.google.com/document/',
            'docs.google.com/presentation/',
        ],
        'directives' => [
            'frame-src' => ['https://calendar.google.com', 'https://docs.google.com'],
        ],
    ],

    'instagram' => [
        'setting' => 'csp_embed_instagram',
        'default' => false,
        'scope' => 'page',
        // <blockquote class="instagram-media"> and
        // <script src="//www.instagram.com/embed.js"> from a post's "Embed"
        // (#1368). Like X, a pasted <script> carries no nonce, so it does
        // not run on a strict-mode front page.
        'markers' => ['www.instagram.com/embed.js'],
        'directives' => [
            'script-src' => ['https://www.instagram.com'],
            'frame-src' => ['https://www.instagram.com'],
        ],
    ],

    'facebook_page' => [
        'setting' => 'csp_embed_facebook_page',
        'default' => false,
        'scope' => 'page',
        // The Page Plugin, either as the SDK
        // (<script src="https://connect.facebook.net/.../sdk.js">, which
        // has the same nonce limit as X) or as its iframe
        // (www.facebook.com/plugins/page.php) (#1368)
        'markers' => ['connect.facebook.net/', 'www.facebook.com/plugins/page.php'],
        'directives' => [
            'script-src' => ['https://connect.facebook.net'],
            'frame-src' => ['https://www.facebook.com'],
        ],
    ],

    'google_fonts' => [
        'setting' => 'csp_embed_google_fonts',
        'default' => true,
        'scope' => 'site',
        'markers' => [],
        'directives' => [
            'style-src' => ['https://fonts.googleapis.com'],
            'font-src' => ['https://fonts.gstatic.com'],
        ],
    ],
];
