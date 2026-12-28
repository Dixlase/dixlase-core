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

return [

    /*
    |--------------------------------------------------------------------------
    | Core signing identity
    |--------------------------------------------------------------------------
    | key_id is set on the manifest at signing time and looked up for
    | verification. Default is a Core-dedicated key (decision h); it can be
    | switched to reuse the plugin/authority key without code changes.
    */
    'key_id' => env('DLS_CORE_SIGNING_KEY_ID', 'dixlase-core-2026'),
    'algorithm' => 'ed25519',
    'hash_algorithm' => 'sha256',

    // Manifest + detached signature live at the core root, parallel to the
    // plugin signature.sig convention. Both are excluded from the hashed set.
    'manifest_file' => 'core-manifest.json',
    'signature_file' => 'core-signature.sig',

    /*
    |--------------------------------------------------------------------------
    | Offline-pinned public keys (root trust anchor)
    |--------------------------------------------------------------------------
    | Core is the root of trust and must verify at install time, possibly with
    | no network and no key-distribution plugin present. Pin the current public
    | key(s) here ("pin the root, fetch the leaves"). The verifier checks these
    | first, then falls back to AuthorityPublicKeyResolver for online rotation.
    |
    | Format: 'key_id' => 'base64:...' (or plain base64) pins the key at the
    | "official" tier. To pin one at a lower tier, or to give it a display
    | name, write an array instead:
    |
    |     'key_id' => [
    |         'key' => 'base64:...',
    |         'tier' => 'partner',            // official (default), verified,
    |                                         // partner, community
    |         'label' => 'Acme Ltd.',         // shown instead of the key_id
    |     ],
    |
    | The label is the only signer name the admin panel will show. The one in
    | the signature sidecar ('signed_by') is outside the signed payload, so a
    | signer can put anything there (#1098); a label here is a name core
    | ships, like the tier.
    |
    | This list is the ONLY source of a key's trust tier. A key_id's prefix
    | grants nothing: it is a name, and whoever publishes the key chooses it,
    | so 'dixlase-verified-*' and 'partner-*' used to award their own badge to
    | anyone who asked (#845; 'official' was narrowed to pinned keys in #445).
    | A tier is therefore something core states by shipping the key in a
    | release -- a third party's key included.
    */
    'pinned_public_keys' => [
        // The Authority key that signs the official plugins and themes
        // (rotated 2026-09-26). A pinned key_id is verified with this value
        // only, never with what the Authority returns -- see
        // App\Support\PinnedPublicKeys. A new official key has to be added
        // here in a core release before extensions signed with it are shown
        // as official -- unless a pinned root key certifies it, which is how
        // every yearly key from 2027 on is trusted (see pinned_root_keys).
        'dixlase-authority-2026' => [
            'key' => 'base64:Xn22kURy4V7xrHup/C4VmwMbr6PDeMNWe15iRZkXQ1Q=',
            'label' => 'Dixlase Authority',
        ],
        // 'dixlase-core-2026' => 'base64:REPLACE_WITH_CORE_PUBLIC_KEY',
        //
        // A third party's key names its tier, because nothing else grants
        // one. This is where a "Verified" or "Partner" badge comes from, and
        // the only place a signer's name can come from.
        // 'partner-example-2026' => [
        //     'key' => 'base64:REPLACE_WITH_PARTNER_PUBLIC_KEY',
        //     'tier' => 'partner',
        //     'label' => 'Example Ltd.',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pinned root keys
    |--------------------------------------------------------------------------
    | Keys that vouch for signing keys instead of signing extensions (#1369).
    | A root key signs two documents the key-publishing service hands out:
    |
    | - a key certificate, which makes a signing key that is NOT pinned above
    |   trusted at a tier, so a yearly key needs no core release;
    | - the revocation list, which withdraws a signing key -- pinned ones
    |   included -- without a core release.
    |
    | Each entry lists the tiers its certificates may grant; a certificate
    | naming any other tier is ignored. Two roots are pinned so that losing
    | the one in use does not need an urgent release: the second is a sealed
    | backup. A root key itself can only be withdrawn by a core release.
    |
    |     'dixlase-root-a' => [
    |         'key' => 'base64:...',
    |         'tiers' => ['official'],
    |     ],
    */
    'pinned_root_keys' => [
        // The root in use: it certifies each yearly Authority key and signs
        // the revocation list.
        'dixlase-root-a' => [
            'key' => 'base64:t+H3qc4zAUo7syglFWWnsSgNlFtEM/Hf4molUgmxx8Y=',
            'tiers' => ['official'],
        ],
        // The sealed backup, kept apart from A and used only if A is lost or
        // leaked.
        'dixlase-root-b' => [
            'key' => 'base64:ZXlSs0c6Qs12BVjUq+dVatF8TE4q0/9lRz8HCyTjOYA=',
            'tiers' => ['official'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Hash target — curated Dixlase first-party code
    |--------------------------------------------------------------------------
    | Each entry is a path relative to the core root. Directories are hashed
    | recursively; individual files are hashed if present. This set must equal
    | what ships in the release ZIP minus runtime-mutable paths, so the manifest
    | matches a deployed install (see .claude/plans/core-signing.md §5).
    |
    | vendor/ is intentionally NOT hashed (non-deterministic across composer/PHP
    | versions); composer.lock is hashed instead. Built assets (public/assets)
    | are excluded too (vite output differs in dev).
    */
    'include' => [
        'app',
        'bootstrap/app.php',
        'bootstrap/providers.php',
        'config',
        'database',
        'lang',
        'resources',
        'routes',
        'stubs',
        'artisan',
        'composer.json',
        'composer.lock',
        'public/index.php',
        'public/setup-required.php',
        'public/robots.txt',
        'public/favicon.ico',
        'public/.htaccess',
    ],

    /*
    | Substring/glob patterns excluded from the hash even inside included dirs.
    | The manifest + signature files are listed defensively (they live at the
    | root, outside the included dirs, so they are never walked anyway).
    */
    'exclude_patterns' => [
        '.git',
        '.github',
        '.DS_Store',
        '__MACOSX',
        'Thumbs.db',
        'desktop.ini',
        '.gitignore',
        '.gitkeep',
        'core-manifest.json',
        'core-signature.sig',
    ],

    /*
    |--------------------------------------------------------------------------
    | Verification result cache (seconds)
    |--------------------------------------------------------------------------
    | Hashing the curated set is sub-second but still should not run on every
    | admin page load. The verifier caches its result and recomputes on demand
    | / after an update.
    */
    'cache_ttl_seconds' => (int) env('DLS_CORE_INTEGRITY_CACHE_TTL', 3600),

    /*
    |--------------------------------------------------------------------------
    | Allow removing/waiving the core signature (dangerous)
    |--------------------------------------------------------------------------
    | Gate for the eventual admin danger-zone + core-scope waiver/remove. Off in
    | production; enable on dev/customized installs. (Phase 3 wiring.)
    */
    'allow_unsign' => (bool) env('DLS_CORE_ALLOW_UNSIGN', false),

];
