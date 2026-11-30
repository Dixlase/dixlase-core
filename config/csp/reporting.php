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
    'excluded_paths' => [
        'install',          // Installation screen (DB not configured)
        'install/*',        // Installation screen subpath
        '/csp-report',      // CSP report endpoint itself
        '/api/*',           // API (as needed)
    ],

    /*
    |--------------------------------------------------------------------------
    | Log Violations
    |--------------------------------------------------------------------------
    |
    | Whether to log CSP violations
    |
    */
    'log_violations' => true,

    /*
    |--------------------------------------------------------------------------
    | Log Channel
    |--------------------------------------------------------------------------
    |
    | Channel to output CSP violation logs
    |
    */
    'log_channel' => 'csp',

    /*
    |--------------------------------------------------------------------------
    | Report Flood Controls
    |--------------------------------------------------------------------------
    |
    | A browser posts one report per blocked load, so a single page whose
    | third-party widget requests a blocked asset can post several reports a
    | second for as long as it stays open. Each one is a full framework
    | request, so the endpoint bounds them.
    |
    |   report_dedupe_seconds   Identical reports -- same directive, blocked
    |                           URI and document URI -- are accepted once per
    |                           window; the repeats cost one cache read each.
    |                           0 disables deduplication.
    |
    |   report_throttle         The route's `throttle` middleware spec, as
    |                           "requests,minutes". A hard per-client ceiling,
    |                           applied by IP because the endpoint carries no
    |                           session. An empty value removes the throttle.
    |
    |   report_summary_minutes  How often one line is written saying how many
    |                           reports were discarded, so dropping them is
    |                           never silent. 0 disables the summary.
    |
    */
    'report_dedupe_seconds' => (int) env('CSP_REPORT_DEDUPE_SECONDS', 60),

    'report_throttle' => (string) env('CSP_REPORT_THROTTLE', '120,1'),

    'report_summary_minutes' => (int) env('CSP_REPORT_SUMMARY_MINUTES', 5),

    /*
    |--------------------------------------------------------------------------
    | Blocklist Sources
    |--------------------------------------------------------------------------
    |
    | Source for deny domain list
    | Fetch known malicious domains from external blocklists
    |
    */
    'blocklist_sources' => [
        // Tracking & ad blocking
        'tracking' => [
            'name' => 'Tracking & Advertising',
            'name_en' => 'Tracking & Ads',
            'description' => 'Ad networks, tracking services, analytics, etc.',
            'description_en' => 'Ad networks, tracking services, analytics, etc.',
            'lists' => [
                // Peter Lowe's Ad and tracking server list
                'https://pgl.yoyo.org/adservers/serverlist.php?hostformat=nohtml&showintro=0',
                // AdGuard Tracking Protection
                'https://raw.githubusercontent.com/AdguardTeam/cname-trackers/master/data/combined_disguised_trackers.txt',
            ],
        ],
        // Malware
        'malware' => [
            'name' => 'Malware',
            'name_en' => 'Malware',
            'description' => 'Known malware distribution sites',
            'description_en' => 'Known malware distribution sites',
            'lists' => [
                // URLhaus Malware URLs (domains only)
                'https://urlhaus.abuse.ch/downloads/hostfile/',
            ],
        ],
        // Phishing
        'phishing' => [
            'name' => 'Phishing',
            'name_en' => 'Phishing',
            'description' => 'Phishing fraud sites',
            'description_en' => 'Phishing scam sites',
            'lists' => [
                // OpenPhish feed
                'https://openphish.com/feed.txt',
            ],
        ],
        // Cryptocurrency mining
        'cryptominer' => [
            'name' => 'Cryptocurrency mining',
            'name_en' => 'Cryptominers',
            'description' => 'Browser-based cryptocurrency mining scripts',
            'description_en' => 'Browser-based cryptocurrency mining scripts',
            'lists' => [
                // NoCoin list (hoshsadiq/adblock-nocoin-list)
                'https://raw.githubusercontent.com/hoshsadiq/adblock-nocoin-list/master/hosts.txt',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Blocklist Cache TTL
    |--------------------------------------------------------------------------
    |
    | Blocklist cache time (seconds)
    | Default: 86400 seconds (24 hours)
    |
    */
    'blocklist_cache_ttl' => env('CSP_BLOCKLIST_CACHE_TTL', 86400),

    /*
    |--------------------------------------------------------------------------
    | Extra dev-tool exclusion patterns
    |--------------------------------------------------------------------------
    |
    | CSP violation reports whose blocked URI, source file or script sample
    | contains one of these substrings are treated as dev-tool noise and not
    | logged. Core ships generic patterns (Vite's default :5173, HMR, etc.);
    | this adds operator-specific ones, typically a Vite dev-server port on a
    | non-default port. Comma-separated, e.g. CSP_DEV_TOOL_PATTERNS=":44173".
    | Report-noise filtering only — it does not affect the emitted policy.
    |
    */
    'dev_tool_patterns' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CSP_DEV_TOOL_PATTERNS', ''))
    ))),
];
