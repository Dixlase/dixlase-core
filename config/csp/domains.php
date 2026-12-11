<?php

/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU Affero General Public License version 3 or later, as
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
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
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
    /*
    |--------------------------------------------------------------------------
    | Default Sources
    |--------------------------------------------------------------------------
    |
    | External hosts every site allows, each listed with the directives it
    | belongs to. They are added as written, never sorted by the keywords
    | below, so a host that serves fonts or frames never lands in
    | script-src (#1200). Bunny Fonts and Font Awesome are part of the
    | baseline in config/csp/directives.php.
    |
    | Integrations that need a host only while they are in use add it
    | themselves: the CAPTCHA drivers (www.gstatic.com,
    | challenges.cloudflare.com, ...) through CaptchaCspProvider, plugins
    | through CspPolicyProvider. A site that loads something else, such as
    | the Google Maps JavaScript API, adds its hosts as custom directives.
    |
    */
    'default_sources' => [
        // Google Fonts: the stylesheet, then the font files
        'https://fonts.googleapis.com' => ['style-src'],
        'https://fonts.gstatic.com' => ['font-src'],

        // Google Maps embed (https://www.google.com/maps/embed?...)
        'https://www.google.com' => ['frame-src'],

        // YouTube embed
        'https://www.youtube.com' => ['frame-src'],
        'https://www.youtube-nocookie.com' => ['frame-src'],

        // Gravatar
        'https://www.gravatar.com' => ['img-src'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Trusted Domains
    |--------------------------------------------------------------------------
    |
    | Extra hosts for this installation, sorted into directives by the
    | keywords below, like the trusted domains entered on the CSP settings
    | screen. Prefer default_sources or custom directives, which say exactly
    | where a host goes.
    |
    */
    'trusted_domains' => [
        // CDN (add as needed)
        // 'https://cdn.jsdelivr.net',
        // 'https://cdnjs.cloudflare.com',

        // Tailwind CSS Play CDN (for development)
        // 'https://cdn.tailwindcss.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin-specific Directives
    |--------------------------------------------------------------------------
    |
    | Additional directives for admin panel only.
    | These are added only on admin panel routes.
    |
    */
    'admin_directives' => [
        // Add any extra directives needed for the admin panel here
    ],

    /*
    |--------------------------------------------------------------------------
    | Front-specific Directives
    |--------------------------------------------------------------------------
    |
    | Additional directives for frontend only.
    | These are added only on frontend routes.
    |
    */
    'front_directives' => [
        // Per-deployment front-end directives are contributed at runtime by CSP
        // policy providers (CspPolicyProvider / CspPolicyRegistry), not hardcoded
        // here. For example, a hosted demo supplies its own sign-up form-action
        // (its base domain and per-tenant subdomain wildcard) through a provider.
    ],

    /*
    |--------------------------------------------------------------------------
    | Domain Detection Keywords
    |--------------------------------------------------------------------------
    |
    | Keyword definitions for automatically categorizing trusted domains
    | into appropriate CSP directives. When domain names contain these keywords,
    | they are added to the corresponding directives.
    |
    */
    'domain_detection_keywords' => [
        // Font-related → font-src, style-src
        'font-src' => [
            'font', 'fonts', 'typekit', 'typography',
        ],

        // Script-related → script-src
        'script-src' => [
            'cdn', 'cdnjs', 'jsdelivr', 'unpkg', 'cloudflare',
            'ajax', 'api', 'sdk', 'js', 'script',
            'recaptcha', 'captcha', 'turnstile', 'challenges',
            'analytics', 'gtag', 'gtm', 'tag', 'tracking',
            'jquery', 'bootstrap', 'vue', 'react', 'angular',
        ],

        // Style-related → style-src
        'style-src' => [
            'css', 'style', 'styles', 'theme',
            'bootstrap', 'tailwind', 'bulma', 'materialize',
        ],

        // Image-related → img-src
        'img-src' => [
            'img', 'image', 'images', 'photo', 'photos',
            'static', 'assets', 'media', 'upload', 'uploads',
            'gravatar', 'avatar', 'icon', 'icons',
        ],

        // iframe/frame-related → frame-src
        'frame-src' => [
            'embed', 'widget', 'iframe', 'frame',
            'recaptcha', 'captcha', 'turnstile', 'challenges',
            'youtube', 'vimeo', 'player', 'video',
            'maps', 'map',
        ],

        // Connection-related (API, WebSocket, etc.) → connect-src
        'connect-src' => [
            'api', 'ws', 'wss', 'socket', 'realtime',
            'graphql', 'rest', 'endpoint',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Purpose Domain Keywords
    |--------------------------------------------------------------------------
    |
    | Keywords for domains used for multiple purposes.
    | Domains containing these keywords are added to multiple specified directives.
    |
    */
    'multi_purpose_keywords' => [
        // CDN domains are multi-purpose
        'cdn' => ['script-src', 'style-src', 'font-src', 'img-src'],
        'cdnjs' => ['script-src', 'style-src', 'font-src', 'img-src'],
        'jsdelivr' => ['script-src', 'style-src', 'font-src', 'img-src'],

        // Generic static domains serve multiple purposes
        'static' => ['script-src', 'style-src', 'img-src', 'font-src'],
        'assets' => ['script-src', 'style-src', 'img-src', 'font-src'],

        // gstatic.com is special (Google static resources)
        'gstatic' => ['script-src', 'style-src', 'img-src', 'font-src', 'frame-src'],

        // Font services provide both stylesheets and font files
        'fonts' => ['style-src', 'font-src'],
    ],
];
