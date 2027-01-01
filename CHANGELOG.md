# Changelog

All notable changes to Dixlase CMS Core are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and Plugin API stability is governed by the policy declared in [`PLUGIN-API.md`](./PLUGIN-API.md#stability-pledge).

This file is the **authoritative source** for Plugin API additions, deprecations, and removals.
Plugin and theme authors are encouraged to subscribe to the GitHub releases of the core
repository to be notified of changes.

## Versioning and the Plugin API

The full policy is in [`docs/development/versioning.md`](./docs/development/versioning.md)
([日本語](./docs/ja/development/versioning.md)). In short:

- Releases follow semantic versioning (`MAJOR.MINOR.PATCH`). A PATCH carries fixes only;
  **new features, changed defaults and new settings ship in a MINOR release**, including
  during the 0.x series. `1.0.0` is reached when Dixlase can be recommended for production
  use.
- **Extension compatibility is decided by `requires.dixlase_api`, not by the core
  version.** An extension declaring `dixlase_api: ^0.1` is unaffected by a core release
  that does not move `ExtensionApi::CURRENT_VERSION` — a core `0.1` → `0.2` included.
  `requires.dixlase` states the *oldest* core the extension works on and is written as a
  floor (`>=0.1.0`), never as a caret.
- During the 0.x beta series the Plugin API — the elements (interfaces, DTOs, services,
  events, Blade components, etc.) enumerated in `PLUGIN-API.md` — is **published but not
  frozen**. Elements may still change in backward-incompatible ways while the design settles.
- Breaking changes to the Plugin API ship only in a MINOR release (e.g. `0.1` → `0.2`),
  never in a PATCH release. A MINOR release is **not** required to contain one, and most
  do not.
- Every breaking change is listed in this file under a **"Plugin API — Breaking"** heading
  with migration notes. Where practical, the old symbol is kept for one release and marked
  `@deprecated`.
- Each breaking change also bumps the `dixlase_api` version
  (`App\Extension\ExtensionApi::CURRENT_VERSION`).
- The Plugin API will be frozen once it has settled. The freeze is announced here and
  marked with the `plugin-api-v1.0` tag. It is **not tied to a particular core version**,
  including 1.0. From that point on, breaking changes ship only in MAJOR releases, with at
  least one full MINOR cycle of deprecation.

---

## [Unreleased]

## [0.3.14] — 2027-01-02

Version 0.3.14 is named by the maintainer; it collects every change since 0.3.13 (#1465, #1470, #1471,
#1472, #1473, #1478, #1479, #1480, #1487, #1488, #1489, #1490, #1491, #1492, #1496, #1497, #1498, #1499,
#1511, #1512, #1513, #1514, #1515, #1516, #1517, #1518, #1519, #1520, #1521, #1530, #1531, #1532, #1540,
#1543, #1544, #1545, #1546, #1547, #1548, #1550, #1551, #1552, #1553, #1554, #1555, #1556, #1557, #1558,
#1560, #1561, #1562, #1563, #1564, #1566, #1567). The extension API (`dixlase_api`) stays at 0.1.

Upgrading: two migrations. `0001_01_01_000064_purge_soft_deleted_media_rows` deletes, once, the media rows
that earlier deletes left soft-deleted, with their tag links; it does not touch storage (#1512).
`0001_01_01_000065_remove_unused_media_settings` deletes the `max_file_size`, `storage_disk` and
`generate_thumbnails` media settings, which nothing read (#1530). Admin routes now check their own screen's
permission as well as the area's: the basic settings overview is for super administrators by default, and
the plugin list's operations also need the permission of the plugin add screen, so review the role settings
if a lower role used those screens (#1511, #1555). The front page screens default to administrator; a site
that saved its own front page roles keeps them, and members below administrator then see the screens
view-only (#1551). Enable API is now applied: while it is off, keyed `plugin.api` routes answer 503
`api_disabled` (the public group and `/api/v1/health` are not affected), and Default Rate Limit applies to
every key without a limit of its own. The Require Signature Verification toggle is gone (#1544). A media
settings list with every file type off now allows no upload, instead of falling back to images and PDF
(#1519). Show on file save can be chosen only in a local environment; a site that already holds it keeps
it (#1560). The default secret provider reads only the process environment, so a secret written only in
`.env` has to reach the process as an environment variable (#1554). Each API key starts a fresh rate-limit
window after the update, because the count now lives in the cache (#1470). A link that an earlier
`make:link-assets` left at `public/assets/admin` stays until the command runs once (#1496). An installed site
writes `storage/framework/installed` on its next request (#1472). A site built from source rebuilds its
front-end assets for the media upload and theme screen changes (#1517, #1518, #1521, #1557).

### Security

- Admin routes in several areas, including media and the front page, checked only the area's permission, not
  the restriction set for the screen each route belongs to. Each route now also checks its own screen: media,
  the front page, the member list, the basic and security settings overviews, themes, plugins, the cache and
  the audit and file logs (#1511, #1555, GHSA-h458-h689-gpfr)
- Deleting a member from the admin follows the member hierarchy: a member cannot delete a member who holds
  a higher role, as editing a member already enforces (#1499, GHSA-wx36-fjc2-cgj2)
- The audit log's CSV export requires the audit log export permission (Super admin by default), and the
  Export CSV button is shown only to members who have it (#1473)
- `dls:theme:install` runs the extension scan gate before the theme's migrations and seeders, as the admin
  install and `dls:plugin:install` do; only a Blocked result stops it (#1498)
- An installed site that has lost its `.env` answers 503 instead of opening the installation wizard, using a
  record of the install kept at `storage/framework/installed` (#1472)
- A media ZIP that contains a file with a forbidden extension (`.exe`, `.js`, `.php`, `.htaccess` and the rest
  of the list) is refused instead of stored with a warning. Hidden files such as `.DS_Store` stay a notice
  (#1514)
- Plugin and theme ZIPs are checked for their uncompressed size, number of entries and compression ratio
  before they are extracted, in the admin uploads and in `dls:plugin:download` / `dls:theme:download
  --extract` (`plugins.archive_limits`: 256 MB, 20,000 entries and a ratio of 100 by default) (#1548)
- An uploaded plugin or theme archive can no longer bring its own `.dixlase-source.json`; only a download
  made by core links an extension to an extension source (#1558)
- A backup restore refuses an archive with an absolute, climbing or otherwise unsafe entry path, before the
  safety snapshot and before any directory is cleared (#1556)
- The default secret provider reads secrets from the process environment (`getenv()`, `$_ENV`, `$_SERVER`)
  instead of `env()`, so the answer no longer depends on whether the config is cached (#1554)
- `spomky-labs/cbor-php`, used by the passkey stack, is updated to 3.5.2 for a published advisory (#1532)
- Once a site is installed, generated links (password reset and e-mail verification among them) take their
  host from `APP_URL`, not from the request's Host header, on plain HTTP as well (#1563)

### Added

- The CSP settings have embed switches for Google Calendar, Forms, Docs and Slides (on by default), Instagram
  and the Facebook Page Plugin (off by default), each allowed only on pages that embed it (#1465)
- Core reserves an AI gateway, switched off: `AiGatewayInterface` and the `Ai` facade for callers,
  `AiProviderInterface` for an AI provider plugin (used only when it declares `permissions.ai.provide`), the
  `AiRequest` / `AiResponse` / `AiUsage` DTOs, and `TrustedPrompt` / `UntrustedInput` to keep instructions
  apart from received text. `AI_ENABLED` is `false` by default and core ships no provider; each call writes an
  `ai_invoked` audit row without the prompt or the input. The `ai.invoke` permission and the `invoke:ai` API
  scope are reserved (#1531)
- `CspComplianceScanner::scanCore()` scans core's own views with the same checks as an extension scan; the
  test suite uses it and also fails on a `javascript:` URL (#1516)

### Changed

- The per-key API rate limit, and the per-IP limit of the public group, are counted in the cache instead of
  by counting `api_request_logs` rows on every request. A 429 carries `Retry-After` (#1470)
- The API settings take effect: while Enable API is off, keyed `plugin.api` routes answer 503 `api_disabled`
  before any key lookup, and Default Rate Limit (`api_rate_limit`, 60 when unreadable) applies to keys without
  their own limit. The Require Signature Verification toggle, which could only refuse every request, is
  removed (#1544)
- The front page screens default to administrator, as every front page action already required. A site whose
  role settings let a lower role in shows the screens view-only (#1551)
- With every file type switched off in the media settings, nothing can be uploaded, and the upload screen and
  the media selector say so; `dls:media:import` refuses as well (#1519)
- The media screens' wording follows what they do: the Japanese heading matches the menu label, the search
  help names caption and description, and the caption and alt text help speak of files, not images (#1515)
- `dls:plugin:download --extract` refuses a plugin directory that already exists, as `dls:theme:download`
  does, and `dls:plugin:update` points an unlinked plugin to `dls:plugin:install <Directory> --source=<id>`
  (#1497)
- `make:link-assets` no longer links the admin views into `public/assets/admin`, reports a plugin or theme
  link that fails, and exits with 1 then (#1496)
- The README describes the release ZIP as it ships, and the quick install needs only PHP (#1488)
- The revision diff component's header comment is in English (#1552)

### Fixed

- Database cleanup removes only the rows each cleanup describes: used or invalidated recovery codes, and
  expired or deleted backup records. Clean Up All runs (#1471)
- The member list keeps its role and status filters selected, and role options carry the role values (#1478)
- The force-logout-all messages are translated (#1479)
- A member cannot delete their own account from the admin screens, and the screens no longer offer it (#1480)
- Profile: the passkeys and codes screen shows its own heading (#1487); the overview card shows the
  two-factor mode in effect (#1489); saving the basic information keeps a pending e-mail change (#1490); an
  emptied passkey name falls back to the suggested name (#1491); the password requirement list follows the
  security settings (#1492)
- Deleting a media file deletes its row and tag links as well, instead of leaving a soft-deleted row that
  nothing could reach (#1512)
- The media delete buttons are shown only to members who may delete files, and a refused delete returns to
  the list with a message instead of an error page (#1513)
- The media upload screen's messages are translated (#1517), and the warnings the server returns, such as a
  sanitised SVG, are shown under each file (#1518)
- The media Tags menu item is shown to every role that can use the media list (#1520)
- After the core update swaps the source, the remaining Artisan steps run in a new PHP process where the host
  can start one, and the classes the updater needs are loaded before the swap, so old and new class
  definitions are not mixed (#1540)
- API error responses in core's error format are logged instead of throwing after the response (#1543)
- Theme ZIPs can be uploaded from the theme add screen, within the same size limit as plugin uploads (#1545)
- Deleting a plugin that is still registered uninstalls it by name and completes (#1546)
- The dashboard has a single `<h1>`, and Getting started closes once the steps offered to the member are
  visited (#1547)
- The theme uninstall dialog offers to remove the theme's tables, as the plugin dialog does (#1553)
- The theme screens follow the plugin screens: no Uninstall button for the default theme, Pending Verification
  for a pending signature, the simple mode card, a confirmation before an online download, the default and
  active theme checks on delete, and the just-added highlight (#1557)
- Front page screens: a refused create or update is reported as an error, the reset buttons follow view-only
  and stay while a file change waits, both screens share one reset confirmation, Show on file save is
  offered only where it is available, and the file storage warning describes what happens (#1560)
- `storage/framework/install-finalize-pending` is ignored by git, like the install marker beside it (#1550)
- A role override saved for a plugin screen now reaches every route under that screen, including routes whose
  name is longer than the declared key; defaults are unchanged (#1566)

### Removed

- Media options that could never match: the Audio filter of the media list, the webm, mov, avi and doc size
  categories, and the TEX warning of the settings screen (#1521)
- Media settings that nothing read: the hidden `max_file_size` field and the seeded `max_file_size`,
  `storage_disk` and `generate_thumbnails` rows, with the settings screen's unused lang keys (#1530)
- `ScriptAuthoringPolicy::carriesCustomCss()`, which core never called, and `FrontSettingsTableSeeder`, whose
  keys nothing read (#1560)

composer.lock locks dixlase/dixlase-onepage v0.6.7, the theme's latest release.

## [0.3.13] — 2026-12-31

Version 0.3.13 is named by the maintainer; it collects every change since 0.3.12 (#1419, #1440, #1441,
#1442, #1443, #1444, #1452, #1456, #1457, #1458, #1460, #1461, #1462, #1463, #1464). The extension API
(`dixlase_api`) stays at 0.1.

Upgrading: no migrations. A page with a Turnstile widget that was rendered before the update refuses its
token once; reloading the page fixes it (#1462). An installed site whose `.env` has lost its `APP_KEY` now
stops with 503 instead of generating a new key (#1443).

### Security

- The admin passkey login is rate limited per IP: 20 challenge and verify requests a minute (#1440)
- The installation wizard's database and mail connection tests are rate limited per IP: 10 a minute (#1441)
- An installed site never rewrites its `.env` or generates a new `APP_KEY`; a site without a key answers
  503 (#1443)
- Failed API key authentications are counted per IP; past 10 a minute the IP gets 429 before the key is
  looked up (#1444)
- Resending the two-factor e-mail code is limited on the server by `two_fa_resend_interval_seconds`,
  not only by the countdown on the screen (#1460)
- The login identifier check has its own per-IP rate limit (#1461)
- reCAPTCHA v3 and Turnstile tokens are checked against the form's action, and Turnstile now renders the
  action as `data-action`. A host name check against the site's host can be turned on with
  `CAPTCHA_VERIFY_HOSTNAME`; it is off by default (#1462)
- YouTube's hosts move from the default `frame-src` to an embed switch (`csp_embed_youtube`, on by default),
  allowed only on pages that embed a video (#1464)

### Added

- `dls:settings:get [key] [--site=] [--json]` reads the settings as the application resolves them, with
  stored secrets masked (#1442)
- The base settings overview has a Content settings card showing how many revisions are kept (#1458)
- The README has a Laravel Herd (macOS) setup section (#1419)

### Changed

- The Mailer select offers only the mailers the settings can save (`smtp`, `sendmail`, `log`), and every
  request that takes a mailer validates against that list (#1456)
- `dls:maintenance:on --until` reads its value in the site's display timezone, as the settings screen does,
  and the text output of the maintenance commands shows times on the site's clock; `--json` is unchanged
  (#1457)
- `PLUGIN-API.md` lists `x-content-editor.type-icon` and the classes kept on the API boundary (#1463)

### Fixed

- Installing a plugin or a theme from the command line, and the theme the installation wizard registers,
  now write the first version-history row, as installing from the admin panel does (#1452)

## [0.3.12] — 2026-12-30

Version 0.3.12 is named by the maintainer; it collects every change since 0.3.11 (#1403, #1405, #1406,
#1408, #1410, #1411, #1413, #1414, #1415, #1417, #1421, #1423, #1425, #1427, #1429, #1431). The extension
API (`dixlase_api`) stays at 0.1.

Upgrading: every core command now starts with `dls:` and has one name (#1405). The old names keep working
as aliases until GA and print a notice on stderr naming the new one; scripts and cron entries that call
them should move to the new names. No migrations.

### Security

- `postcss-selector-parser` is moved to 6.1.6 through `overrides` (GHSA-67xj-gfww-g738). It is a build-time
  dependency; the built assets are unchanged (#1411)
- The admin panel warns on the plugin list, the theme list and the file integrity screen when a cached
  signing key's certificate has expired, or when the revocation list has not been fetched for 30 days
  (#1406)

### Added

- Commands for work that needed the admin panel until now:
  - Media: `dls:media:list`, `show`, `update`, `delete` (#1403)
  - Members: `dls:member:list`, `show`, `create`, `update`, `delete`, `sessions`, `logout` (#1413)
  - Maintenance mode: `dls:maintenance:on`, `off`, `status` (#1417)
  - Audit log: `dls:audit:list`, `dls:audit:export` (CSV or JSON) (#1423)
  - Personal data: `dls:privacy:export`, `dls:privacy:erase` (#1425)
  - Backups: `dls:backup:delete`, `dls:backup:note` (#1427)
  - Themes: `dls:theme:download` from an extension source (#1429)
  - Front page: `dls:front:show`, `create`, `update` (#1431)
- The commands that change media, members, maintenance mode, personal data or the front page take `--as`
  and check the same permission as the admin panel, and their changes reach the audit log as they do from
  the panel
- `--json` on `dls:backup:list`, `dls:plugin:list`, `dls:theme:list`, `dls:site:list`, `dls:source:list` and
  `dls:role:list` (#1421)

### Changed

- Core commands are renamed to the `dls:` prefix, one name each: `dixlase:csp:*`, `security:*`, `lockdown`,
  `audit:integrity`, `maintenance:check-auto-release` and `webhooks:*` take `dls:`; the CAPTCHA commands
  move to `dls:security:`; `dls:cleanup` becomes `dls:database:cleanup`; `dls:theme:enable` becomes an
  alias of `dls:theme:switch` (#1405)
- `dls:plugin:list` shows ID, name, slug, version and status, sorted by name (#1421)
- The audit log's CSV export applies the actor and plugin filters the screen applies, so it exports what
  the screen shows (#1423)
- Documentation pages that held only links or placeholders, and the incident report, are removed from
  `docs/` (#1414, #1415)

### Fixed

- Saving new mail settings keeps the three tests they have just passed, instead of asking for them again
  (#1408)
- Installing or updating an extension from the admin finds Homebrew's Composer on Apple Silicon when PHP-FPM
  runs without a PATH (#1410)

## [0.3.11] — 2026-12-30

Version 0.3.11 is named by the maintainer; it collects every change since 0.3.10 (#1385, #1390, #1392,
#1395, #1397, #1399). The extension API (`dixlase_api`) stays at 0.1.

Upgrading: the 2026 signing key is no longer pinned. A site trusts it through its certificate, which it
fetches once from the key-publishing service and then caches, as it already does for the 2027 key. Until
that first fetch succeeds, an extension signed with the 2026 key is reported as pending rather than
official. No migrations.

### Security

- `egulias/email-validator` is updated to 4.0.7 (GHSA-gqww-hx7q-rvqm, GHSA-8fc8-4g95-gg3h; high),
  `league/commonmark` to 2.12.1 (GHSA-5gh6-chcf-gvwv; medium) and `nette/utils` to 4.1.7
  (GHSA-hccp-p4jh-xqp3; low) (#1392)
- The 2026 signing key is trusted through its root-key certificate instead of being pinned, so every
  official signing key is now trusted the same way and can be withdrawn by the revocation list.
  Extensions signed with it stay official, under the same name. The defaults of
  `extension-sources.default_authority_key_id` and `official_key_id` move to `dixlase-authority-2027`
  (#1397)

### Changed

- While a file change made outside the admin is waiting, the front page cannot be edited: the form and
  the Save button are withheld, a save sent from an older tab is refused, and a new Discard button writes
  the applied content back to the files and records `front_page.file_change_discarded` in the audit log.
  `<x-content.file-changes>` takes optional `discardUrl` and `locked`; without them it renders as before
  (#1390)

### Fixed

- Profile Settings shows the appearance mode's name instead of its translation key (#1385)
- Uploaded SVGs keep their gradients, clip paths, filters and other camelCase elements; the sanitizer
  compared them in lower case against a list written in SVG spelling and dropped them (#1395)
- Installing or updating an extension from the admin finds the PHP and Composer beside the PHP-FPM
  binary serving the site, for self-contained PHP builds that start FPM without a PATH (#1399)

## [0.3.10] — 2026-12-28

Version 0.3.10 is named by the maintainer; it collects every change since 0.3.9 (#1344, #1362, #1366,
#1370, #1371, #1377, #1378, #1379, #1380, #1381). The extension API (`dixlase_api`) stays at 0.1.

Upgrading: the install now requires a symbol in the administrator password, as the wizard already said.
Automation that passes `dls:install --admin-password` or `DIXLASE_ADMIN_PASSWORD` needs a password with a
symbol. Password rules after the install still follow the password policy in the security settings. Two
migrations add the tables for key certificates and the revocation list.

### Security

- `nesbot/carbon` is updated to 3.17.0 for GHSA-5cvh-686p-h46c (medium) and GHSA-3hfg-7jjg-93f8 (low);
  a long input string could take a long time to parse (#1371)
- Signing keys can be trusted through two pinned root keys. A yearly signing key that a root key has
  certified is shown as official without a core release, and a signed revocation list can withdraw a
  signing key, pinned keys included; an extension signed with a revoked key is reported as invalid. The
  list is fetched daily by `dls:signing:revocations`. The 2027 signing key is trusted through its
  certificate rather than pinned. See `docs/development/security/signing-keys.md` (#1370)
- The install requires a symbol in the administrator password, as the screen says, so the first
  administrator is held to the same default policy as every later account (#1377)

### Added

- Recent re-authentication is part of the Plugin API: a plugin route can require it with the
  `recent_auth` middleware alias (`recent_auth:N` for a shorter window). See
  `docs/development/plugins/recent-authentication.md` (#1344)
- The install's confirmation step shows the timezone, and in advanced mode the environment and debug
  mode as well (#1381)

### Fixed

- The shared Alpine components `accordion`, `toggle`, `tabs` and `clipboardCopy` are registered on every
  page, without replacing the `modal` factory behind `<x-ui-modal>` (#1362)
- The editor-type icon in lists takes the colour of the text around it instead of a colour of its own,
  so it no longer reads as a status (#1366)
- The install's database password field shows an explanation instead of text that looked like a
  validation error (#1378)
- Reloading the install's mail step after every test has passed keeps its heading complete (#1379)
- The install's test mail carries the site name entered in the wizard instead of "Dixlase" (#1380)
- On the install's environment step, the admin URL prefix no longer runs under the dropdown arrow
  (#1381)

## [0.3.9] — 2026-12-25

Version 0.3.9 is named by the maintainer; it collects every change since 0.3.8 (#1347, #1351, #1353,
#1356, #1357, #1358, #1360, #1361). The extension API (`dixlase_api`) stays at 0.1.

Upgrading: saving the mode screen in simple mode no longer lowers a security setting that is already
stronger than recommended. It raises only the weaker ones.

### Security

- `spomky-labs/pki-framework` is updated to 1.6.5 for GHSA-p4fv-3wh4-fgcj (medium; a crafted certificate
  chain could take several seconds of CPU to validate) (#1361)

### Added

- In the media library's selection mode, "Remove all tags" removes every tag from the selected files
  after a confirmation that names how many files change. Each change is audited; the tags themselves
  are kept (#1347)

### Changed

- Simple mode treats each recommended security value as a floor: it raises a setting that is weaker and
  keeps one that is as strong or stronger, so a site hardened in advanced mode is no longer weakened.
  The session lifetime is capped at 120 minutes, session encryption is no longer turned off, and an
  extension preset of `development` is raised to the default preset (#1360)

### Fixed

- The terminal command on the Updates screen works on the site it is shown on: a Docker-installer site
  gets `docker compose exec dixlase.test php artisan dls:core:update`, any other site
  `php artisan dls:core:update`. The screen says where to run it, and no longer asks for composer or
  npm afterwards (#1356)
- With the ZIP security check off, the ZIP detail settings are greyed out and read-only; before, they
  did not react to the toggle (#1351)
- The install screens work under the strict Alpine build: the database connection test, the progress
  screen and the copy buttons (#1353)

### Development

- A test that inserts expired sessions no longer fails now and then when Laravel's session cleanup runs
  (#1357)
- `axios` is updated to 1.22.0 (#1358)

## [0.3.8] — 2026-12-22

Version 0.3.8 is named by the maintainer; it collects every change since 0.3.7 (#1317, #1319, #1325,
#1326, #1327, #1328, #1329, #1331, #1337, #1338, #1339, #1340, #1341, #1342, #1343, #1345). The extension
API (`dixlase_api`) stays at 0.1.

Upgrading: with the default settings a login lockout now lasts 30 minutes, as the settings screen says,
instead of about 15. A restore whose safety snapshot fails now stops instead of overwriting the site; use
`dls:backup:restore --no-snapshot` to restore without one on purpose.

### Security

- `laravel/fortify` is updated to 1.45.0 for GHSA-72pr-vgpx-x986 (medium; the response time of a failed
  login could tell a registered e-mail address from an unknown one) and GHSA-j2hx-42rj-gx4f (low; the
  login throttle could be bypassed). `laravel/passkeys` moves to 0.3.1 with it; passkeys registered before
  the update keep working (#1331)
- `league/commonmark` is updated to 2.11.1 for GHSA-3jp3-hwvj-8g9p (medium; a small Markdown document
  could exhaust PHP's memory limit) (#1345)
- A password change ends the member's other sessions and clears the remember-me token; the session in use
  continues under a new ID. Changing the e-mail address sends a notice to the previous address (#1342)
- A login lockout lasts for the configured duration, counted from the last failure, for accounts, IP
  addresses and the second step (#1340)
- Unlocking a member, or a successful login, clears failures recorded under the account name as well as
  the e-mail address (#1339)

### Added

- `security:admin-url` shows the address of the admin login screen, and `security:reset-password` sets a
  member's password at a hidden prompt, applies the site's password rules, ends the member's sessions and
  is audited (#1341)
- "New Backup" in the admin panel creates the backup in a background process, so a large site no longer
  hits the web server's time limit. The list shows the backup in progress and reports the result (#1329)
- A restore that would put back the database or the core source of a different core version warns first;
  new backups record the core version (#1328)
- The media library list shows each file's tags, each linking to the library narrowed to that tag (#1319)

### Changed

- A restore stops before overwriting anything when its safety snapshot fails, and records the failure in
  the restore history (#1327)
- The mode screen describes what simple and advanced mode do, and no longer mentions a menu visibility
  setting that does not exist (#1317)

### Fixed

- `security:mail-bypass` takes effect: while it is active, the e-mailed two-factor code counts as
  unavailable. Its `password_reset` and `all` scopes, which never had an effect, are refused (#1337)
- With the configuration cached, the mail server is no longer reported as not configured, which hid the
  password reset and stopped login notifications (#1338)
- The backup list and `dls:backup:list` show the signature state instead of a status that always read
  "unchecked" (#1326)
- The backup documentation no longer describes options that do not exist (#1325)

### Development

- A test records which state-changing routes verify CSRF; all but three, each with its reason, do (#1343)

## [0.3.7] — 2026-12-21

Version 0.3.7 is named by the maintainer; it collects every change since 0.3.6 (#1304, #1307, #1308,
#1309, #1311, #1313). It removes the field-type system from the Plugin API. As an exception to the
policy above, the maintainer ships this removal in a patch release and keeps `dixlase_api` at 0.1, while
core is in beta: no official extension uses the removed elements.

### Plugin API — Breaking

- The field-type system is removed: `FieldTypeInterface`, `FieldDefinition`, `FieldTypeRegistry`, the
  field types under `app/Fields`, `<x-form-field>` and `BlockDescriptor::configFields()`.
  `BlockDescriptor::$configSchema` is a plain array again. **Migration:** an extension that uses field
  types carries its own classes and views, and reads `$configSchema` as an array. Content events and the
  `fields` of an API resource stay (#1307)

### Changed

- The security values recommended in simple mode are defined in one place, which the installer, the
  automatic configuration and the setting defaults all read. On a new install, password reset is on, a
  member gets 10 recovery codes, and blocklist checking is on for every category (warning only). The mode
  screen says that simple mode overwrites these values on every save (#1308)

### Fixed

- On a site that runs a release's `vendor/`, the edit screens with unpublished file changes and the
  screens that show a revision diff no longer answer 500. `sebastian/diff` is now a runtime dependency
  (#1313)
- Simple mode shows IP access control and file integrity read-only instead of hiding them, so a
  restriction set in advanced mode can be seen while it is in force (#1309)
- The frontend build of a new install no longer prints two warnings, about `__dirname` in
  `vite.config.js` and the install script of `@parcel/watcher` (#1304)

### Development

- The `superAdmin()` state of `MemberFactory` can be used; it named an enum case that does not exist
  (#1311)

## [0.3.6] — 2026-12-20

Version 0.3.6 is named by the maintainer; it collects every change since 0.3.5 (#1280, #1282, #1284,
#1286, #1288, #1291, #1294, #1296, #1298). The extension API (`dixlase_api`) stays at 0.1.

### Added

- Media tags can be managed from the command line: `dls:media:tag:list` (`--json`), `create`, `rename`,
  `delete`, `attach` and `detach`. The changing commands act as the member given with `--as`, who must be
  active and hold the media edit permission, and record the same audit log entries as the admin panel.
  Files are given by media ID or public path; `attach`, `detach` and `delete` take `--dry-run` (#1294)
- The media library's tag filter has a "No tag" option, which narrows the library to files without a
  tag. The media selector API accepts `tag=none` as well (#1298)

### Changed

- The media settings screen, the sidebar reset and seven directives on the admin settings screens run
  under the strict (CSP) Alpine build, and two unused role permission partials that it refuses are
  removed (#1280, #1284, #1286)
- The examples and hints for an extension's license (the supply-chain guide, the `missing_license` lint
  hint, the license validator's message and the licensing config) suggest `GPL-3.0-only`. `-or-later`
  identifiers are still accepted (#1291)
- `composer audit` lists the Pint `cache-file` advisory (GHSA-x3fj-vxgr-g763) as ignored, with the
  reason, until Pint is upgraded. Pint is a development tool and is not run on a site (#1282)

### Fixed

- The media library's file type filter shows its labels instead of translation keys (#1296)
- Two messages that were half English in Japanese (theme uninstalled, mail test results reset) are
  translated, and the English one reads as a message instead of a button label (#1288)

## [0.3.5] — 2026-12-19

Version 0.3.5 is named by the maintainer; it collects every change since 0.3.4 (#1274, #1276, #1277).
The extension API (`dixlase_api`) stays at 0.1.

### Changed

- The bundled OnePage theme is v0.6.7 (#1274)

### Fixed

- Shortcodes inside `<pre>`, `<code>`, `<script>`, `<style>` and `<textarea>` are shown as written
  instead of being run, so a post can explain `[blog]` in a code example. `[[tag]]` outputs `[tag]`
  without running the shortcode, and a lone extra bracket is kept instead of dropped (#1276)
- The two-factor recovery code count setting takes effect: a site set to 10 gets 10 codes instead of
  5. The count is limited to 5–10 on the settings screen, in the request and when codes are generated.
  The settings screen's limits for the resend interval (up to 300 seconds) and maximum attempts (at
  least 3) now match what is accepted, and the regeneration interval is accepted and described in hours
  (1–168) (#1277)

## [0.3.4] — 2026-12-18

Version 0.3.4 is named by the maintainer; it collects every change since 0.3.3 (#1265, #1267, #1268,
#1269, #1271). The extension API (`dixlase_api`) stays at 0.1.

### Security

- `security:two-fa-recovery reset-codes` now replaces the member's stored recovery codes. It used to
  report a reset and print new codes while the old codes stayed valid. The command uses the same
  recovery-code and status services as the profile screen, so the number and format of the codes, the
  counts in `status` and `list`, and the handling of the site-wide two-factor setting match the screens.
  If you used `reset-codes` to revoke codes on an earlier version, have the member regenerate them from
  their profile screen (#1268)

### Changed

- Dixlase Core is licensed under the GNU Affero General Public License version 3, without "or later".
  The source headers, the manifests and the license documents say so; the license text itself is
  unchanged (#1265)

### Added

- `<x-content-editor.type-icon>`, a small `@api` component that shows on a list screen which editor a
  record is written in. Its icon, colour and label come from `ContentEditorType` (#1271)

### Fixed

- The release ships the license texts of the bundled webfonts (Figtree, Font Awesome) under
  `public/assets/build/licenses/`, and `THIRD-PARTY-LICENSES.md` lists what is redistributed. The build
  fails when a package's license file is missing (#1267)
- The deploy workflow runs `composer install` again when the installed packages do not match
  `composer.lock`, so a deploy whose Composer step was interrupted is completed by the next one instead of
  leaving the old packages in place (#1269)

## [0.3.3] — 2026-12-18

Version 0.3.3 is named by the maintainer; it collects every change since 0.3.2 (#1221, #1223,
#1231, #1234, #1235, #1236, #1237, #1239, #1240, #1241, #1244, #1245, #1247, #1249, #1250, #1252,
#1255, #1257, #1258, #1259, #1260). The extension API (`dixlase_api`) stays at 0.1.

### Security

- Symfony is updated to 7.4.27 (`error-handler`, `http-foundation`, `http-kernel`, `mailer`, `mime`,
  `routing`, `serializer`) for the advisories published on 2026-12-16, among them CVE-2026-149603,
  CVE-2026-149628, CVE-2026-149604, CVE-2026-149605, CVE-2026-149606, CVE-2026-149610 and
  CVE-2026-149613 (#1255)
- `guzzlehttp/guzzle` is updated to 8.8.1 (GHSA-jxpx-53gf-mvvw) (#1259) and `composer/installers` to
  2.4.0 (GHSA-cq4x-wmwc-7frq) (#1241)

### Added

- `App\Contracts\Front\FrontRegionRegistry` and `<x-front-region>` (`@api`): an extension can add a
  view to a named region of a theme's layout, so a theme no longer includes a plugin's view by name.
  The first region is `header.actions`. Nothing changes on a site until a theme renders the region
  (#1255)
- Field types `image`, `video` and `document`: each opens the media selector filtered to its own type
  and stores the media item's ID (#1252)
- `x-media.selector` and `x-media.picker` take `initialType`, to open already filtered to one type
  (#1249)
- `App\DTO\Media\MediaDTO` and `MediaRepositoryInterface::findDto()`, and one place that builds a
  media item's public URL (#1250)

### Changed

- **Upgrade note:** hosts that an enabled extension declares under `csp` in its manifest now reach
  the `Content-Security-Policy` header, validated as before. They used to be ignored, because the
  manifest was looked up by slug instead of directory (#1236)
- **For extension authors:** an extension that implements `MediaRepositoryInterface` itself, rather
  than calling it, has to add `findDto()` (#1250)
- The plugins screen shows "Blocked" only when the server refuses the activation, and says which rule
  refused it. A conflict with the CSP mode is shown as a caution (#1239)
- The update screen and its actions are reserved for the super administrator by the routes
  themselves (#1244)
- The bundled OnePage theme is 0.6.6 (#1260). An installed theme is not changed by a core update

### Fixed

- A member outside the lockdown allowlist can sign out during a lockdown instead of getting an error
  (#1240)
- The "send verification email" button no longer locks you out of your own account or the initial
  administrator's: both are refused, with the reason (#1231)
- The dashboard and the admin bar offer only the links a member can open (#1234)
- Text values in the extension scan results are escaped (#1223)
- A release whose tag is not a version is no longer taken for an update (#1245)
- The installation no longer stops when the generated Tailwind source file cannot be written (#1247)
- `dls:theme:switch` (#1237) and the other readers of the enabled theme (#1257) work on the current
  site's row. Installs with one site are not affected
- The theme preview container shows its scale again, and runs under the strict (CSP) Alpine build
  (#1221)

### Documentation

- The CSP guide and the permission guidelines describe the manifest keys that are read:
  `csp.external_domains.<type>` (#1235)

### Development

- Vite is updated to 8.4.4 for CVE-2026-140097, which concerns a development server exposed to the
  network. Built files and live sites are not affected (#1258)

## [0.3.2] — 2026-12-13

Version 0.3.2 is named by the maintainer; it collects every change since 0.3.1 (#1207, #1208,
#1210, #1215, #1216, #1217, #1218, #1219). It contains no breaking change to the Plugin API, and
the extension API (`dixlase_api`) stays at 0.1.

### Added
- `<x-content-editor.public-url>` (`@api`): the public-URL block for content editors, with a copy
  button, an open link while the URL answers, and a path before the slug (such as a parent page)
  that follows its own field (#1210)
- The content editor sends the title to the live preview, and `<x-content-editor.preview-frame-listener />`
  (`@api`) is the frame side of the preview protocol, placed once in a preview frame view (#1215)
- `<x-content-editor.publish-settings>` (`@api`), the `App\Traits\HasPublishWindow` trait and the
  `App\Http\Requests\Concerns\ValidatesPublishWindow` concern: one publish section, visibility test
  and date handling for every content editor (#1216)
- `App\Services\Seo\ContentSeoMeta` and `App\Http\Requests\Concerns\ValidatesSeoMeta` (`@api`): one
  helper over `SeoMetaProviderInterface` for editors with SEO fields (#1217)
- `<x-content-editor.source-language>`, `App\Services\I18n\SourceLanguageChange` and
  `App\Http\Requests\Concerns\ValidatesSourceLanguageChange` (`@api`): the source-language field and
  the confirmation before changing it to an untranslated language (#1218)
- The CSP settings screen has a switch per embed service (X post embed, Google Maps JavaScript API,
  Google Maps iframe embed, Google Fonts). A page-scoped service adds its hosts only to pages that
  embed it (#1219)

### Changed
- The default trusted hosts are added only to the directives they serve (`default_sources` in
  `config/csp/domains.php`), so fonts hosts no longer appear in `script-src` and a Google Maps
  iframe works without a manual entry. `www.gstatic.com`, `challenges.cloudflare.com`,
  `maps.googleapis.com` and `maps.gstatic.com` are no longer defaults; the CAPTCHA drivers still
  add their own hosts when enabled (#1208)
- **Upgrade note:** a site that loads the Google Maps JavaScript API or X's post embed turns on
  that service on the CSP settings screen; both are off by default (#1208, #1219)
- The plugin source aggregate for Tailwind leaves each plugin's admin views out, so utilities used
  only on plugin admin screens no longer reach the front CSS. Paths a plugin declares in
  `tailwind_content` are still scanned (#1207)

## [0.3.1] — 2026-12-11

Version 0.3.1 is named by the maintainer; it collects every change since 0.3.0 (#1195, #1198,
#1199, #1203). It contains no breaking change, and the extension API (`dixlase_api`) stays at
0.1.

### Security
- The Composer dependencies with published advisories are updated: `laravel/framework` 13.46.0,
  `guzzlehttp/guzzle` 8.7.0, the Symfony 7.4 components 7.4.26, `spomky-labs/pki-framework`
  1.6.4, `spomky-labs/cbor-php` 3.5.0 and `web-auth/webauthn-lib` 5.3.18. `composer audit`
  reports no advisories afterwards (#1203)

### Changed
- The bundled OnePage theme is v0.6.2 (#1195)
- The admin layout and the maintenance page measure the banner stack and set up the main area's
  transition through registered Alpine components instead of inline `x-init`, so they work with
  the strict (CSP) Alpine build (#1199)

### Fixed
- A modal whose own form the browser refuses stays open and points at the invalid field, instead
  of closing and hiding it (#1198)

## [0.3.0] — 2026-12-06

Version 0.3.0 is a milestone named by the maintainer; it collects every change since 0.2.21. It
contains no breaking change, and the extension API (`dixlase_api`) stays at 0.1, so extensions
need no change. Upgrading: the admin and app layouts no longer load Figtree from a font
provider; it is bundled and served by the site. `ADMIN_RECENT_AUTH_MINUTES` is now listed in
`.env.example`, and the value set on the security settings screen takes precedence over it.

### Security
- A `?safe=` link opens a confirmation page instead of turning safe mode on at once. Safe mode
  comes on from its button, and Cancel changes nothing (#1150)
- `laravel/framework` is updated to 13.45.0 for CVE-2026-142611 (#1165)

### Added
- The front page editor has a Preview button that opens the full themed page, saved or not, in a
  new tab, as the Blog and Pages editors do (#1161, #1164)
- The operator can set how long a re-authentication stays valid on the security settings screen
  (5–180 minutes; the default stays 15) (#1186)
- Admin navigation items take `route_params` and `permission_key`, so an extension can give each
  record its own sidebar section (#1174)

### Changed
- The bundled theme is DixlaseOnePage 0.6.1 (#1191)
- Figtree is bundled and served from the site, so no font provider is contacted and `font-src`
  needs no third-party host (#1175)

### Fixed
- Media: an upload is held to the size limit of its own file type, so files over 2 MB can be
  uploaded within their type's limit (#1182); the upload screen shows why a file was refused
  instead of `[object Object]` (#1188); a picked file that is not an image shows an icon and its
  name (#1187); a refused upload is logged at info level (#1190)
- The front page editor's preview draws no CAPTCHA (#1153)
- Sites with locale URL routing can run `route:cache` again: plugin web route names stay unique
  (#1155)
- Safe mode: the safe theme layout loads Tailwind and the core script, and safe mode is kept in
  the admin session and read on the front as well (#1173, #1150)
- API resource providers that share one class are all kept (#1185)
- Strict-build Alpine: the media and verification e-mail helpers, the admin URL settings, the
  new-tab preview helper and the plugin download confirmation work (#1158, #1159, #1168, #1170)

## [0.2.21] — 2026-11-30

Upgrading: the mail settings are now open to the super administrator only; an administrator who
used them through a lowered menu permission no longer can. The CSP report endpoint takes three
new settings with defaults (`CSP_REPORT_DEDUPE_SECONDS`, `CSP_REPORT_THROTTLE`,
`CSP_REPORT_SUMMARY_MINUTES`), and `CSP_LOG_LEVEL` now also sets what the endpoint accepts.

### Security
- A guarded admin operation asks for the password or a passkey in a modal on the same page and
  then carries on, instead of sending the member to the confirmation screen to repeat the
  operation. Forms (with the button that sent them), guarded downloads, and `fetch` / axios
  requests after a `423` are covered; cancelling sends nothing. The step-up is audited with
  `via: modal`, and too many wrong passwords still end the session. The confirmation screen stays
  for pages without scripts and links opened in a new tab (#1126, #1142)
- The mail settings (screen, save, tests) need the super administrator role on top of the menu
  permission, since they carry every account's mail, two-factor codes included (#929, #1133)
- The CSP report endpoint decides whether a report would be logged before doing any other work,
  accepts identical reports once per window, is rate limited, and writes a periodic line counting
  what it discarded (#1138, #1141)
- Dependencies flagged by `composer audit` are updated, among them `web-auth/webauthn-lib`
  5.3.17 and Symfony 7.4.24 (#1134)

### Added
- The Tailwind plugin-source aggregate can be built from the plugin manifests on disk
  (`dls:tailwind:regenerate-plugin-sources --from-disk`), and falls back to it when the database
  cannot be queried, so a build with no database gets a populated file. Each plugin's
  `resources/views` is included as well (#781, #1135)

### Fixed
- A CAPTCHA widget is no longer drawn in a preview, which is never submitted (#1128, #1129)
- `FreshInstallBootstrapperInterface::resetAuditTrail()` tolerates a database copied from an
  older schema that lacks the newer audit tables (#1130, #1131)
- With the strict Alpine build, a plugin or theme can be updated one at a time again, the API key
  details show their values, and the media card's copy-URL and delete buttons work (#1122,
  #1127, #1123, #1132, #1119, #1139)

## [0.2.20] — 2026-11-24

### Added
- Plugin API: `App\Contracts\Install\FreshInstallBootstrapperInterface` brings a copy of an
  installed site to a fresh-install state. `resetAuditTrail()` empties the audit trail and
  resets its chain, so the audit health reads as empty, and `recordCoreBaselineAudit()` records
  the core baseline audit from the baseline file already on disk, as the installer does. Both
  work on the default connection. `dixlase_api` stays at `0.1.x` (#1117, #1118)
- Plugin API: `ApiResourceDTO` gains `contentFormat` (`html`, `markdown` or `blocks`, serialised
  as `content_format`) and `fields`, the resource's typed values keyed by field key. Both are
  optional and placed last, so existing calls keep working; `meta` stays for provider extras.
  The shape is documented in `api-reference/resources.md` (#1101, #1111)

### Fixed
- With the strict Alpine build, the confirmation dialogs on many admin pages (front page,
  members, media, plugins, themes, API keys, backup, cache, database, logs, updates) and the
  media selector open again; they used to fail with "Undefined variable" (#1113, #1121)

## [0.2.19] — 2026-11-23

Upgrading: run `php artisan migrate`. It adds the signature columns to the backup records. The
most sensitive admin operations now ask for a password or passkey confirmed in the last 15 minutes
(`ADMIN_RECENT_AUTH_MINUTES`); a script that drives those routes gets `423` until the member
confirms. Backups are now taken on a schedule, which needs the Laravel scheduler (cron) to run.

### Security
- Sensitive admin operations require a recent confirmation of the member's password or one of
  their passkeys. Without it a page is sent to a confirmation screen and comes back, a form returns
  to its page to be submitted again (never replayed), and a script request gets `423` with the
  confirmation URL in `X-Dixlase-Recent-Auth`. Signing in does not count, and five failed
  confirmations in a row end the session (#675, #1095)
- An extension's trust tier is taken from the list of pinned keys rather than from the shape of
  its `key_id`, so a key can no longer choose its tier by its name (#845, #1097)
- The signature panel shows the key a signature verified against, not the signer name its sidecar
  claims, which the signature does not cover (#1098, #1103)
- Backups are signed with the integrity key, and a restore or rollback checks the signature after
  the hash. A missing or mismatched signature refuses the restore before anything changes, unless
  it is accepted explicitly (`--allow-unverified-signature`, or the confirmation in the admin), and
  both outcomes are audited. A site without a key behaves as before (#635, #1073)
- The dashboard shows its audit, member and system widgets only to members who can open the
  screens they come from (#844, #1096)
- Clearing the file logs needs the SUPER_ADMIN permission; ADMIN can still download them (#843,
  #1075)

### Added
- Backups run on a schedule: the database daily by default, with retention cleanup, configurable
  in the backup settings (daily or weekly, and targets). A failed scheduled backup notifies the
  administrator and shows a banner until one succeeds, and Site Health gains a "Backups" item
  (#635, #1072)
- `dls:backup:create --format=json` prints one JSON object with the result, for tools that run a
  backup before changing a site (#780, #1067)
- Custom roles take effect: a member with a custom role is judged by its base preset plus its
  per-site overrides, and an explicit `deny` wins (#912, #1066)
- Plugin API: field types that extensions share — `FieldTypeInterface`, `FieldDefinition` and
  `FieldTypeRegistry` — covering the admin input, validation, storage and API value of a field
  (#1105, #1110)
- Plugin API: content events. `DixlaseEvents` gains a `content` category (created, updated,
  published, unpublished, deleted) with one payload, `ContentEventPayload`, delivered by webhooks
  as well; the front page fires them first (#1099, #1108)
- Plugin API: `App\Contracts\TranslationSearch` and `LocaleHelper::findTranslatedKeys()` let an
  extension search translated fields; with no provider bound the helper returns no keys (#536,
  #1074)
- Content editor: the new-tab preview reuses one tab, and the preview's admin bar offers "Back to
  the editor". `window.Dixlase.openPreviewTab(url)` does the same for a saved preview (#1079,
  #1080)

### Changed
- The bundled theme is locked at DixlaseOnePage v0.6.0 (#1114)
- 23 classes that were not in `PLUGIN-API.md` no longer carry the `@api` tag. No extension
  referenced any of them (#1089, #1090)
- Saving mail settings that resets the mail tests now says so, with the number of two-factor
  accounts affected, and a banner stays until the tests pass again (#932, #1068)
- More admin screens work with the strict Alpine build: the post editor's preview, the front page
  preview, the profile two-factor screens and the member privacy delete form (#1078, #1081,
  #1082, #1086, #1087, #1088, #1094, #1112)

### Fixed
- Between 1024 and 1279px the admin sidebar is painted in the shape that was stored (#1083, #1085)
- Two success messages no longer show `<br>` as text (#1070, #1071)
- A release test build from a branch no longer fails at the ZIP step (#533, #1069)

## [0.2.18] — 2026-11-16

Upgrading: run `php artisan migrate`. It adds the table that records where audit log retention
cut the chain. `php artisan dls:integrity:generate-baseline --force` now also needs
`--reason="…"` to replace an existing baseline; scripts that pass `--force` alone fail until they
add it.

### Security
- `laravel/framework` moves from 13.33.0 to 13.40.0, with its dependencies (#1038, #1040).
  Releases below 13.40.0 are affected by
  [GHSA-63hm-g96r-2m2q](https://github.com/advisories/GHSA-63hm-g96r-2m2q) (low)
- The file-integrity baselines and the enabled-plugins cache are sealed with the integrity key,
  so a party that can write files but not run code can no longer produce versions core accepts.
  Replacing a baseline requires a reason (`--reason` on the command, a field in the admin modal)
  and is recorded in the audit log (#803, #1037)

### Added
- Plugin API: `FrontPageBodyProviderInterface` lets an extension supply the *body* of a theme's
  front page — what a theme shows between its hero and its footer — while the theme keeps its own
  layout. It is the body-granularity counterpart to `FrontPageProviderInterface`, which replaces
  the whole response for `/`: a body provider may offer many choices (a page each, say) so an
  operator picks a particular one, and rendering stays with the provider, so the plugin's own
  display settings apply without the theme knowing any of their keys. `FrontPageBodyResolver`
  aggregates the providers for a theme's chooser and renders the stored choice, returning null —
  so the theme falls back to core's front page content — whenever the choice names a provider that
  is absent, unavailable or can no longer resolve its id. Declare the `front-page-body` capability
  in `plugin.json` and tag the provider on `plugin.capabilities`. The per-site
  `front_page_display` setting is resolved first, so a body choice applies only while that
  setting is `theme` (#1043, #1046, #1060, #1061)
- Plugin API: `App\Contracts\I18n\EnabledLocales` gives extensions the site's enabled locales and
  its default without reading a translation provider's classes or config. `LocaleHelper` answers
  for a single-language site when nothing is bound (#624, #1053)
- Plugin API: `App\Contracts\Multilingual\TranslatableContentTypes` tells an extension whether the
  translation provider took up a content type it declares in `plugin.json`, through
  `LocaleHelper::translatableTypeRegistered()` (#814, #1054)
- Content editor: **Insert embed** is available in the HTML editor too, and an `@[service](URL)`
  line alone in its paragraph becomes an embed in an HTML body, with its CSP origin added the same
  way as in Markdown (#1031, #1033)
- Content editor: an **Insert link** button (also Cmd/Ctrl+K) in the Markdown and HTML editors,
  with an "Open in a new window" switch. `javascript:`, `data:` and similar URLs are refused
  (#1032, #1034)

### Changed
- A file changed outside the admin is now said to be **applied**, not published, on the edit
  screen, the dashboard banner, the alert mail and the integrity command. Applying copies the file
  into what the site serves; whether visitors see the record is still decided by its status
  (#1026, #1029)
- The update screen and the 503 / 500 pages shown during an update say what to do (wait and
  reload, or contact the site administrator), and the in-progress page matches the admin palette
  (#1044, #1045)
- More admin screens and shared components register their Alpine data instead of writing inline
  expressions, in preparation for the CSP build of Alpine: the security settings, the member
  screens, and the shared form, dialog, two-factor and appearance components (#589, #1030, #1041,
  #1055, #1056, #1057, #1058)

### Fixed
- Deleting old audit rows no longer makes seal and chain verification report tampering. Every
  path that deletes audit rows records the cleanup first, cuts whole days from the start of the
  chain, retires the seals of the deleted days and records a signed retention point that
  verification accepts in place of the first row. The database cleanup screen and
  `dls:cleanup --type=audit_logs` go through the same path and no longer empty the table with
  `days = 0`. A site that pruned rows the old way recovers by running retention once (#1048,
  #1059)
- The CSP commands check the mode strictly, so static analysis passes with Laravel 13.40 (#1039,
  #1040)
- `PLUGIN-API.md` lists `FrontPageBodyResolver`, and `PLUGIN-API.ja.md` catches up with the
  front-page body contract and DTOs (#1062)

## [0.2.17] — 2026-11-14

Upgrading: run `php artisan migrate`. It adds the columns the keyed audit log needs; until it has
run, audit rows are written unkeyed as before.

### Added
- Plugin API: `FrontPageProviderInterface` lets an extension choose what the site front page
  (`/`) displays. A new per-site `front_page_display` setting takes `theme` (the default theme
  front page), `forbidden` (a 403), or a registered provider's slug; when it names a provider,
  core serves that provider's `renderFrontPage()` for `/`, falling back to the theme front page
  while it is unavailable. Declare the `front-page` capability in `plugin.json` and tag the
  provider on `plugin.capabilities`. This replaces taking over the `/` route and calling the
  non-`@api` front controller directly (#1012, #1014)
- Admin: the Front settings page has a **Front page display** control to choose what the site
  front page (`/`) shows — the theme front page (the default), hidden (403), or a page from an
  installed plugin that registers a front-page provider. The choice is the per-site
  `front_page_display` setting, saved through an audited settings change and validated against
  the available options (#1027, #1028)
- The audit log hash chain is keyed with a rotatable integrity key (#665, #1024). New rows are
  HMAC-SHA256 and record their key version; rows written before keying keep verifying. Daily
  seals are signed with the same key, each verified with the key of its own version. Create the
  key with `php artisan dls:integrity:key` (`--rotate` adds a new version). A new install gets
  one from the installer; an existing site keeps working unkeyed until the key is created, and
  Site Health recommends creating it

### Fixed
- The remaining admin screens show their times in the display timezone instead of UTC: the
  front page and online plugin detail "last update", the updates screen (last check and failed
  updates), the last permission scan on extension cards, the last audit log verification on the
  dashboard, and the media upload times (#765, #1022)
- Saving the CSP settings no longer ends in a server error on a site that runs from built
  assets, and the confirmation dialog opens after saving (#1013, #1015)

## [0.2.16] — 2026-11-13

### Security
- `grpc/grpc` moves from 1.82.0 to 1.85.0 (#1021). Releases below 1.84.1 bundle a CA store that
  trusts compromised eMudhra intermediate CAs
  ([GHSA-gvrc-7wf9-p7hg](https://github.com/grpc/grpc/security/advisories/GHSA-gvrc-7wf9-p7hg)).
  It comes in through `google/gax`; nothing else in the lock moves

### Fixed
- The backup screens show their times in the display timezone instead of UTC: the created time
  in the list and the detail, the retention date, and the restore history (#765, #1008). A
  backup kept with no time limit still says so
- The active session list, on the sessions page and on the member edit page, shows the start
  time in the display timezone, and the exact time behind "last active" too (#765, #1018)

## [0.2.15] — 2026-11-12

### Added
- Plugin API: `CaptchaHelper::verifyGlobally($request, $action)` verifies a CAPTCHA token for
  an endpoint that is not one of core's named forms (e.g. a plugin's own POST endpoint), using
  the globally configured CAPTCHA without the per-form gate, and returns a plain `bool` that
  fails closed. The caller gates on the no-form `shouldShowCaptcha()` itself, so a non-form
  endpoint can require a CAPTCHA through the `@api` surface instead of resolving the concrete
  `CaptchaDriver` (#1010, #1011)

### Changed
- CSP: the demo sign-up `form-action` and its `DEMO_BASE_DOMAIN` default (`demo.dixlase.org`)
  are no longer hardcoded in `config/csp/domains.php`. A hosted demo now supplies its own
  `form-action` (base domain and per-tenant subdomain wildcard) at runtime through a CSP
  policy provider (`CspPolicyProvider` / `CspPolicyRegistry`). Non-demo installs are
  unaffected — the base `form-action` default (`'self'`) stays (#1003, #1004).

### Removed
- Demo: the transitional fallbacks to the legacy demo runtime config are removed now that
  extensions supply these values through the seams. `VisiblePluginsResolver` no longer reads
  `demo.visible_plugin_slugs`, `DemoModeHelper::expiresAt()` no longer reads
  `dixlase.demo_expires_at`, and the `demo_expires_at` key is dropped from `config/dixlase.php`.
  A core install with no demo extension is unaffected — both already answered null in that case
  (#1005, #1006).

### Fixed
- The security screens show their times in the display timezone instead of UTC: the latest
  integrity scan on the overview, the scan history, the baseline and core-manifest times, the
  scan detail and the CAPTCHA's last test (#765, #998)

## [0.2.14] — 2026-11-11

### Added
- Plugin API: `VisiblePluginsProviderInterface` lets an extension choose which plugins appear
  on the plugins admin screen — for example a curated public demo that hides internal or
  infrastructure plugins. Core aggregates the slugs from every registered provider; with none
  registered, every plugin is shown. Declare the `visible-plugins` capability in `plugin.json`
  and tag the provider on `plugin.capabilities` (#992, #994)
- Plugin API: `App\Contracts\Demo\DemoExpiryProvider` lets an extension supply the demo
  banner's sandbox expiry. Register it in the container
  (`$this->app->singleton(DemoExpiryProvider::class, …)`); core asks it when rendering the
  banner and falls back to the legacy `dixlase.demo_expires_at` config while none is
  registered (#996, #997)

### Changed
- The CSP-report "dev tool" exclusion no longer hardcodes specific Vite dev-server ports.
  Core keeps generic patterns (including Vite's default `:5173`); operators add their own
  via `CSP_DEV_TOOL_PATTERNS` (comma-separated), merged into `config('csp.dev_tool_patterns')`.
  Report-noise filtering only — no effect on the emitted policy (#999, #1000)

### Fixed
- `<x-form-button>` rendered as a link now forwards the attributes it is given, as the button
  form already did, and `xClick` works on it (#941, #995). `onclick` is still dropped. Edit
  links that already passed a `title`, in the member list and the Pages page list, now show it

## [0.2.13] — 2026-11-10

### Supported versions
- The supported database floors are now the oldest versions their vendors still support:
  **MySQL 8.4+** (was 8.0+), **MariaDB 10.11+** (was 10.6+), and **SQLite 3.35+**, which the
  requirements now list (#987, #989). MySQL 8.0 and MariaDB 10.6 reached end of life in 2026.
  No code changed: a site on an older server keeps running, but it is outside the supported
  range. The development setup guide no longer lists PostgreSQL, which is neither supported
  nor tested

### Fixed
- The install wizard checks for PHP 8.3, the floor core requires, and says "PHP 8.3+" (#988,
  #990). It used to check for 8.2, so on PHP 8.2 it reported the requirement as met
- A model's revisions come back newest first even when several were saved within the same
  second (#985, #986). On some databases the oldest of them could come first
- The admin sidebar opens full by default from 1024px (`lg`) instead of 1280px, so labels are
  no longer cut off at 1024–1279px (#969, #971). A rail chosen by hand is still remembered
- The overview pages' card grids switch at the same widths: one column below 768px, then two,
  three from 1024px and four from 1280px (#970, #972)

### Internal
- CI runs every PHP version on SQLite, MySQL 9.7 and MariaDB 12.3, PHP 8.3 on the supported
  floors (MySQL 8.4, MariaDB 10.11), and, as a warning only, on MySQL 8.0 and MariaDB 11.8
  (#981, #982). The Migration Test moves to MySQL 8.4

## [0.2.12] — 2026-11-10

### Fixed
- System Information opens on a site that runs on SQLite (#955, #956). It answered 500 there,
  because it asked the database for its version with a query SQLite does not have; it now uses
  the driver's own version call, which every driver supports. On MariaDB the page now shows the
  plain version number (`10.11.6`) without the `-MariaDB-…` suffix
- The log screens and the log download accept only a `YYYY-MM-DD` date for the day to show
  (#968). Any other value counts as no date being chosen, instead of making the page fail

### Changed
- A fresh install bundles the OnePage theme v0.5.6 (#979). A core update does not change a
  theme that is already installed

### Internal
- The core and plugin test suites run on every PHP version from 8.3 up: 8.3, 8.4, 8.5, and
  8.6 while it is a development build (#973, #974)

## [0.2.11] — 2026-11-09

### Fixed
- The add-extension screen shows the version that Download will install (#958, #962). It used
  to read each manifest from the repository's default branch, so a card could advertise a
  `-dev` version while Download installed the latest release. The card now reads the manifest
  at the newest version tag, and Download takes that tag's Release asset, or the tag's own
  archive when the tag has no Release. An extension published as a tag without a Release is
  therefore installed from the tag, not from a branch, and is offered updates afterwards. A
  repository with no version tag at all is still listed, marked on its card as a development
  branch
- Choosing a date in the log file list shows that day's log again (#952, #959). The date
  selector used an inline handler that the CSP refuses; it is now a plain form with a Show
  button. The close button of the recovery-code error state works for the same reason
- The messages shown when recovery codes are generated, regenerated too soon or fail to
  generate are translated in English and Japanese (#960, #961)

### Changed
- A fresh install bundles the OnePage theme v0.5.5 (#957). A core update does not change a
  theme that is already installed

### Plugin API — Changed
- `ExtensionSourceInterface::listPlugins()` and `listThemes()` document two more keys in each
  entry, `ref` (the tag or branch the entry was read from) and `ref_type` (`tag` or `branch`)
  (#962). Core treats both as optional, so a source that does not return them keeps working;
  its cards simply carry no development-branch mark

### Documentation
- The Composer installation guide puts the steps first and the reference after them (#963,
  #964). Nothing was removed

### Internal
- The unused `components/extension/card` view is removed (#959). Nothing rendered it, it was
  not part of the Plugin API, and the plugin and theme cards in use are unchanged. The test
  for inline event handlers no longer keeps an allow-list, so any inline handler in core's
  views fails it

## [0.2.10] — 2026-11-08

### Added
- The content editor can embed a YouTube video, an X post or a GitHub repository (#731, #851).
  Write `@[youtube](URL)`, `@[x](URL)` or `@[github](URL)` on a line of its own, or use the new
  "Insert embed" button beside "Insert image" in the Markdown editor. Every Markdown editor —
  the front page, pages and the blog — gets it, and the preview and the published page render
  it the same way. YouTube plays in an `<iframe>` on `youtube-nocookie.com`, and a page with one
  adds that origin to `frame-src` itself, so nothing has to be changed in the CSP settings. X
  and GitHub become link cards with no third-party script. A URL that does not match stays a
  plain link

### Security
- The login decides whether a second step can be completed from the factors the account can
  use — an e-mailed code when the mail tests have passed, or an unused recovery code — instead
  of from the site-wide mail test state alone (#923). An advisory will be published separately

### Fixed
- The "Verified / Unverified" control on the member edit form now takes effect when saved
  (#928, #934). It used to change nothing while the page reported success, so a site whose mail
  is not working had no way to mark an existing member verified. Clearing verification is
  refused for your own account and for the initial administrator, so the control cannot lock
  an operator out of the admin panel; marking either one verified is allowed
- `dls:plugin:migrate --pretend` and `dls:theme:migrate --pretend` list the migrations that
  would run and print their SQL (#694, #937). They used to say "No migrations to run" even with
  migrations pending. A pretend run is not recorded in the audit log
- The version-drift banner names a command that fits the direction of the drift (#924, #925).
  When the ledger is ahead of the files on disk it now names `php artisan dls:core:reconcile`,
  which reports what it finds and writes nothing, instead of a command that refuses there
- On the CAPTCHA, IP access control and environment screens, switching a toggle back off dims
  or hides its fields again (#939, #945)
- Saving a file's details in the media library asks for confirmation first, like every other
  admin form, and the button is disabled for a member who may only view (#777, #938)
- The installer loads its icon font before the installing dialog opens, so the dialog's icons
  no longer show as empty boxes (#935, #936)
- The e-mail code screen of two-factor authentication no longer carries an inline handler that
  the CSP refuses (#940, #951). The resend button keeps working as before

### Changed
- The links in the demo-mode banner open in the same tab instead of a new one (#946, #947)

### Plugin API — Changed
- `x-form-button` no longer has an `onclick` prop, and `x-admin.save-button` drops the
  `onclick` prop it declared and never used (#940, #951). Under `script-src-attr 'none'` an
  inline handler never ran, and an `onclick` passed to `x-form-button` is now dropped rather
  than rendered. Use `xClick` instead. `x-form-select` keeps its `onchange` prop and renders it
  as Alpine's `@change` binding. Nothing in core, the bundled theme or the extensions we
  publish passed either prop

### Documentation
- The Composer installation guide says how to stop and restart the local server (#949, #950)

### Internal
- `laravel/octane` is added as a development dependency, for evaluating worker mode (#944,
  #948). It is in `require-dev`, so a production install does not carry it, and no existing
  package moved
- A content test sets the installed flag where the application reads it first and restores it
  afterwards, so it no longer fails when the suite is run as a subset (#926, #927)

## [0.2.9] — 2026-11-07

### Added
- `composer create-project` now builds core's front-end assets and links the bundled theme's
  shipped build itself, so a Composer install no longer ends with two manual steps (#909,
  #915). Both are skipped when already present, a missing `npm` only warns, and
  `DIXLASE_SKIP_BUILD=1` skips them. The new `php scripts/serve.php` starts the built-in server
  the setup wizard needs

### Fixed
- An install is now recorded in the audit log, with the version installed and the member who
  became the first administrator (#917, #920). The event that created the site was the one the
  log did not hold
- A core update or rollback started from the admin panel is recorded with the request it came
  from — IP address, user agent, session and `web` as its source — instead of as a shell run
  (#916, #919). A rollback also records the same fields as an update
- `storage/logs/install.log` is deleted once the installation finishes, so it no longer travels
  into backups that include logs (#889, #906). A core update also removes the file left by a
  site installed with 0.2.0 or earlier, which `GHSA-p76r-g9mq-w6j6` asked operators to delete
  by hand
- The message after `composer create-project` no longer links to a documentation site that is
  not published; it points at the installation guide in the repository (#910, #911)

### Documentation
- `PLUGIN-API.md` lists `MediaImporter`, `MediaImportResult` and `MediaUploadLimits`, added in
  0.2.8 (#918)

## [0.2.8] — 2026-11-06

### Added
- `dls:media:import` registers local files in the media library from the command line, with
  exactly the checks of an upload from the admin: the allowed types and size limit, the MIME
  and SVG checks, SVG sanitising and the `media.uploaded` audit entry (#902, #903). `--as`
  names the member the upload is recorded under, and must be an active member who may upload
  media. A file whose content matches an existing item is reused rather than duplicated, and
  `--json` prints each file's `id`, `path` and `url`, or its error

### Plugin API — Added
- `App\Services\Media\MediaImporter`, `MediaImportResult` and `MediaUploadLimits` (`@api`),
  the service behind `dls:media:import` and the allowed types and size limit it shares with
  the admin upload form (#903). They are not listed in `PLUGIN-API.md` until its next
  regeneration

### Security
- `postcss-selector-parser` is overridden to 6.1.5 (CVE-2026-104844, #904). It runs only at
  build time over this repository's own CSS, and the built assets are byte-for-byte the same

### Changed
- A fresh install bundles the OnePage theme v0.5.4 (#905). A core update does not change a
  theme that is already installed

## [0.2.7] — 2026-11-06

### Fixed
- Updating a plugin or theme now rewrites the local autoload map (#893, #894). Both update
  commands left `composer.local.json` describing the version they had replaced, so a helper
  file that the new version moved or renamed stayed in the map and stopped every request and
  every `artisan` command, and a helper it added was never loaded. The map is rewritten after
  the update passes its checks and before its migrations run; when that fails, the update
  warns and prints the command that repairs it
- The setup wizard no longer shows or installs the admin URL as a bare `admin` (#884, #897).
  The URL was generated only on the mode step, so opening the settings step directly, or a
  session that expired mid-wizard, left it without its suffix. It is now generated wherever
  it is needed, and a URL already chosen is kept
- The release ZIP no longer carries a copy of the bundled theme's built assets under
  `public/assets/themes/` (#898, #899). The copy could stop a later theme update from linking
  its new build, so the site kept serving the previous stylesheet. The link is created on
  install and on core update, as before, and the release now fails if a file appears there

## [0.2.6] — 2026-11-05

### Added
- The setup wizard chooses its defaults and guidance by how Dixlase was installed (#883, #890).
  `DIXLASE_INSTALL_METHOD` (`docker`, `oneliner` or `composer`) names the method;
  `composer create-project` sets it to `composer`. Without it, the wizard recognises Docker by
  its `mysql` / `mailpit` host names
  - Database step: MySQL is preselected under Docker and SQLite everywhere else. The selection
    can still be changed by hand
  - Mail step: Mailpit (`mailpit:1025`) is filled in only under Docker; elsewhere the host is
    empty and the port is 587
  - Each step shows short guidance for the chosen setup, with the background folded under
    **Show details**. Under Docker the mail step links to the Mailpit web interface
    (`DIXLASE_MAILPIT_URL`, or port 8025 of the current host)

## [0.2.5] — 2026-11-05

### Changed
- The release ZIP and new installs use the bundled theme's own build, which ships with the theme
  and is covered by its signature, instead of building the theme again (#881). The bundled theme
  is now v0.5.3. After `composer create-project`, expose the theme's assets with
  `php artisan dls:theme:symlink create DixlaseOnePage` instead of building them; rebuilding the
  theme makes it report as modified. The READMEs say so (#882)
- After `composer create-project`, the message shown starts PHP's built-in server directly
  (`php -S`, run from `public/`) instead of `php artisan serve`, which cannot run the install
  wizard to the end (#879, #880). The Composer guide explains each option
- An extension update checks the requested version and `requires.dixlase` / `requires.php` on
  the downloaded update, before it replaces the installed extension (#878)

### Fixed
- After a plugin update, the plugin's public assets are linked again, as after a theme update
  (#885, #886). A plugin whose new version is the first to ship built assets no longer serves
  its pages without their stylesheet

### Security
- Update `symfony/http-foundation`, `symfony/http-kernel`, `symfony/routing`,
  `symfony/serializer` and `symfony/yaml` to 7.4.23 for the advisories Symfony published on
  2026-11-04 (CVE-2026-118514, CVE-2026-118515, CVE-2026-118516, CVE-2026-45075) (#887)

## [0.2.4] — 2026-11-04

### Fixed
- A site installed with `composer create-project` or from a git clone now finishes
  installing at the wizard's last step (#874, #875). The step stopped with an error saying the
  `symfony/filesystem` package was missing, and the wizard went back to its first screen.
  `public/storage` is now created without that package

## [0.2.3] — 2026-11-04

### Changed
- After `composer create-project`, start the development server with
  `php artisan serve --no-reload` (#867, #870). Without it the server restarts when the
  wizard's database step writes `.env`, and the browser shows an empty response although the
  step succeeded. The installation guide and the message shown after `create-project` say so
- An extension update checks the signature of the downloaded update before it replaces the
  installed extension (#865). An update whose signature does not hold is refused; an unsigned
  update is refused only where the security settings require a signature, as when enabling
  an extension
- Passkey sign-in follows the same lockout, wait and failure messages as the password login
  (#863). The direct **Login with Passkey** button now shows the same failure message for
  every refusal
- The wizard's SQLite file is kept inside the `database` directory (#864). Leave the field
  empty for the bundled `database/database.sqlite`, or give a path inside that directory.
  `php artisan dls:install --db-database` still accepts any path

### Fixed
- With SQLite chosen, the browser wizard gets past the database step and can be completed
  (#866, #869)
- The download pages point at the real repository and hosts, and the ZIP instructions match
  what the release ZIP contains (#868, #871)

## [0.2.2] — 2026-11-04

### Added
- Dixlase can be installed from Packagist with `composer create-project dixlase/dixlase-core`,
  with no GitHub token (#853). The bundled theme resolves from Packagist as well. A Composer
  install carries no built assets, so run `npm run build` and
  `php artisan dls:theme:build DixlaseOnePage` before opening the installer; the message shown
  after `create-project` lists both. The install path is described in the installation guide
  and in the READMEs (#860)

### Changed
- The Composer package leaves out the same files as the release ZIP: tests, CI configuration,
  AI assistant files and developer documents (#853)

### Fixed
- A successful core rollback no longer leaves `vendor.old` behind, which the preflight check
  then reported as the remains of an unfinished update (#857)
- The thumbnail of an extension offered online is served only to members who may open the
  **Add plugin** or **Add theme** page (#858)

### Internal
- Two admin authentication controllers left over from the starter scaffolding, which no route
  reached, were removed (#859)

## [0.2.1] — 2026-11-03

### Added
- A tag input with suggestions that any admin screen can use (#842). It suggests existing tags
  as you type, offers to create a new one, and adds what was typed on Space, Enter or leaving
  the field. The tag that matches the typed text exactly is offered first. The media library
  keeps its tag input as before, now built on the shared one

### Changed
- Signature verification takes the files it compares from the signed manifest, not from the
  extension's `.gitignore` (#847, #848). When a manifest lists a file under a directory the
  extension ignores, that whole ignored directory is compared. A manifest that lists no such
  file is verified exactly as before, so installed extensions are unaffected. **Extension
  releases signed this way declare 0.2.1 as their minimum core; update core first**

### Fixed
- The installer's log records each step without the values it was given (#846)

### Plugin API — Added
- `<x-form-tag-input>`: the media tag input's options plus `tagsUrl`, `maxlength` and its
  texts, which default to `components/form.tag_input.*` (#842). Its Alpine data is registered
  as `tagInput`, and the `tag-input-reset` event clears it

### Internal
- Tests fix the signature comparison's boundary for each way an extension can write its ignore
  rule (#849)

## [0.2.0] — 2026-11-01

### Added
- The admin sidebar collapses to a rail of icons with a label under each (#821). Between 640px
  and 1279px wide it starts as the rail and from 1280px as the full menu, and the tab button
  switches between the two; under 640px it still slides in over the content. Submenus open as
  the same accordion in both shapes, and an open submenu is tinted together with the row that
  opened it (#833)
- A content editor's right sidebar can be grouped into sections that open and close (#826). A
  closed section shows a summary next to its title, a validation error inside it opens it, and
  the viewer's choice can be remembered. The right sidebar's toggle now matches the left
  sidebar's (#828), and on a phone the page behind the open sidebar fades and blurs as it does
  behind the left drawer (#835)
- On the site's front page, the admin bar offers *Edit the front page* to a member who may open
  the front page settings (#831). It replaces the **Design** button, which was shown on every
  page with no permission check of its own
- `php artisan dls:content:publish-files` lists the file-stored content waiting to be published
  and, with `--publish`, publishes it as the **Publish** button does, with a revision and an
  audit entry (#807). `--fail-if-pending` exits non-zero while anything is waiting, for use
  after a deploy

### Changed
- The "publish on file save" mode for file-stored content takes effect only in a local
  environment (`APP_ENV=local`) (#806). Anywhere else it behaves as "publish from the admin",
  whatever is selected, and the settings card says which mode is in effect. The dashboard
  warning for a production site on that mode is gone, since the mode can no longer take effect
  there. **A site that relied on it elsewhere, such as staging, now publishes from the admin or
  with `dls:content:publish-files`**
- In a local environment the file save mode still shows a file change at once, but no longer
  takes it in as the published copy (#809). The change stays pending — counted in the banner
  and shown as a diff on the edit screen — until someone publishes it, so an unpublished change
  can no longer be deployed unnoticed. The mode is now called *Show on file save*
- The front page's create screen offers only the editor types the member may save, and the edit
  screen shows the CSS and JavaScript tabs only to a member who may write them (#818). An
  editor could open the HTML editor and lose everything typed when the save was refused. This
  changes what the form offers, not who may save: saving already required an administrator
- Laravel's default global middleware runs again (#783). Surrounding whitespace is trimmed from
  input, an empty input arrives as `null`, and oversized posts and malformed paths are refused.
  Passwords and content bodies keep their whitespace. **An extension that reads an empty input
  as `''` has to accept `null` as well**; Blog 0.2.0, Menus 0.1.8, Pages 0.3.0 and Inquiry
  0.5.9 already do, so update those before core
- New installations get the official theme's v0.5.2 release (#836)

### Removed
- `public/assets/images/logo.svg`, an old placeholder logo (#802). A custom template that still
  points at `assets/images/logo.svg` should use `assets/images/brand/dixlase-logo.svg`

### Fixed
- Front-side features that recognise a signed-in member, the admin bar on a theme page among
  them, work when sessions are stored on a database connection other than the default (#801)
- Audit log times on the log list and on an entry's page are shown in the display timezone
  (#815)

### Security
- A disabled plugin no longer contributes configuration (#804). Its role and navigation config
  files are not loaded, so disabling a plugin stops its code running from there. A disabled
  plugin is absent from the role-editing screen until it is enabled again; its stored
  permissions are kept. The `providers` a plugin manifest names must lie inside that plugin
- The directory name used to build an extension's path is checked to be a single extension
  directory name, in the one place every caller goes through (#820)

### Plugin API — Breaking
- `App\Traits\AuditableTrait`, deprecated since 0.1.8, is removed (#816). Nothing in core, the
  official extensions or the theme used it; it made model writes look audited without auditing
  them. Record an operation by putting it in a subclass of `App\Actions\AbstractAction` — see
  `docs/development/action-layer.md`. `dixlase_api` stays at 0.1.0: raising it would mark every
  extension that declares `^0.1` incompatible, although none of them uses the removed trait

### Plugin API — Added
- `<x-content-editor.sidebar-section>`: `title`, `icon`, `open`, `summary`, `errorFields`
  (wildcards allowed), `rememberKey` and `divider` (#826)
- `resources/src/common/js/alpine-csp-bridge.js`: the magics `$openModal`, `$closeModal`,
  `$openMediaSelector` and `$closeMediaSelector`, and the global x-data factories registered
  with `Alpine.data()` under their own names, so a template can stop reaching `window` before
  the bundle moves to `@alpinejs/csp` (#823). `@alpinejs/csp` is now `^3.17.4`
- `FileContentPublisher::fileSaveModeAvailable()` and `effectivePublishMode()`, and the lang
  keys `common.content_publish_mode.in_effect_local` and `not_in_effect` (#806)

### Plugin API — Deprecated
- `FileContentPublisher::takeableParts()` always returns `[]` (#809), and
  `DeclaresScriptCapableParts` still compiles but no longer holds anything back (#806). An
  extension implementing `PublishesFileContent` needs no code change; one whose tests assert
  the old local take-in has to update them

### Documentation
- The load-time refusal of incompatible extensions, announced for 0.2.0, moves to 0.3.0 (#824).
  In 0.2.0 an incompatible extension still registers, with a warning

### Internal
- A pull request that changes `VERSION` fails while comment translation entries are pending
  (#812). Dictionary entries are counted whatever their key, and the extraction artefacts and
  the duplicates they hid are removed (#810, #811, #784)
- The README opens with the social preview image (#797), and `PLUGIN-API.md` is regenerated
  (#829)

## [0.1.20] — 2026-10-30

### Added
- Media files can be tagged (#766). Tags are flat and many-to-many, and belong to the media
  library: no file moves and no URL changes. Edit them on the file page next to the alt text,
  add or remove them in bulk from selection mode, and filter the library by tag — the search
  box matches tag names too. *Media → Tags* lists every tag with its count, and members who can
  edit media add, rename and delete tags there; deleting a tag leaves its files. The media
  selector shows tags as filter chips. **Two new tables, `media_tags` and `media_media_tag`,
  are created by `migrate`.** An update from the admin panel runs it; a site that receives core
  by a git deploy runs `php artisan migrate` itself
- File-stored content with changes waiting to be published is listed on the dashboard, and
  administrators are told about it (#746). The dashboard names the first five pending records
  and links each to its edit screen for members who can open it. The first recorded change
  raises a banner and sends one mail; the banner clears when nothing is pending. When the
  scheduler is not running, the dashboard and the front page settings say that detection then
  depends on someone reading the page
- The content editor can offer the CSS tab for Markdown (#761). It is opt-in for the page that
  hosts the editor, so nothing changes where it is not asked for; the JS tab stays with the
  HTML editor
- `<x-form-datetime>`, a datetime field that is shown and saved in the timezone it displays,
  and names that timezone under the field (#763)

### Changed
- Installing, uninstalling, enabling, disabling and deleting a plugin, and installing,
  uninstalling, deleting and switching a theme, are recorded in the audit log when run from
  the command line (#630). The commands now write the entry themselves, so a run from the
  command line is recorded with actor source `cli`, and one from the admin panel is
  recorded once, as before, with the member who asked for it. Deleting an extension's files
  is recorded for the first time (`plugin_deleted` / `theme_deleted`), from the admin panel
  too. An install or enable that `--force` pushed past the license check or the health check
  records what was overridden. `dls:plugin:install` no longer claims to record a refusal it
  did not record
- Running an extension's migrations, rolling them back, running its seeder and building a
  theme are recorded in the audit log (#749). A migration rollback is recorded as a warning,
  because it can drop data. A run that changes nothing writes nothing, and the steps that an
  install, update or rollback runs on its way are not recorded a second time
- An audit entry for a file-stored content change says where the change came from (#745): it
  was made outside the admin, how it was found (a page render or the daily scan), and the hash
  of the published copy before it and of the files as found. The audit log view explains that
  the system is named because Dixlase recorded the change, not because it made it
- New installations get the official theme's v0.4.2 release

### Fixed
- The maintenance window's start and release times are read and saved in the display timezone
  (#763). The fields showed and stored UTC while the rest of the screen used the display
  timezone, so a window typed for 10:00 on a site displaying `Asia/Tokyo` opened at 19:00
- A plugin that fails while it starts no longer stops the whole application (#755). A plugin
  that threw from its provider's `boot()` used to take down every page and every artisan
  command, including the ones an operator would use to disable it. The failure is now
  contained and recorded, and the rest of the site keeps running. A plugin that registers on a
  later pass is no longer reported as failed (#768)
- An extension whose `requires.dixlase` or `requires.php` is not met by the site is reported
  in its health score (#756). Those requirements were checked only by the install and update
  commands, so an extension placed as files — a git checkout, an rsync, a restored backup —
  was never checked. An unmet requirement is a critical finding; a constraint that cannot be
  parsed is a warning

### Security
- `symfony/mime` is updated to 7.4.22. 7.4.19 is affected by CVE-2026-45070, an email header
  injection through non-token characters in MIME parameter names, published by Symfony on
  2026-10-28. Only `composer.lock` changes

### Plugin API — Added
- `App\Contracts\Content\ProvidesFileContentEditLink` (`@api`), optional next to
  `PublishesFileContent`: a record's name and edit-screen URL, so the dashboard's list of
  pending file changes can link to it (#746). An implementation without it is listed with no
  link
- `App\Contracts\ViewerTimezoneResolver` (`@api`). An extension that keeps a member's own
  timezone binds it, and `<x-form-datetime context="viewer">` then shows that member's clock.
  With nothing bound, the field uses the site's display timezone (#763)
- `<x-form-content-editor>` takes `markdownCss` (default `false`); with `assetTabs`, the
  Markdown editor shows the CSS tab (#761)
- `FileContentPublisher::check()` takes an optional `$detectedBy` (`render` by default), so an
  existing caller needs no change (#745)

### Internal
- Tests no longer reach the real working tree: the extension roots are decided in one place,
  the symlink tests leave the real asset links alone, and the install test leaves the tracked
  `VERSION` file alone (#653, #677). The suite reports which database it runs on (#541)
- The rules shared by every contributor live in this repository
  (`resources/ai/shared-rules-{en,ja}.md`), and `CLAUDE.md` is regenerated for the `next`
  branch. Pull requests against `next` run the checks
- How releases are numbered is written down in `docs/development/versioning.md` (#616)
- The README has a header with the mark, links and badges (#787), and the fallback OGP image
  follows the current design (#793)

## [0.1.19] — 2026-10-23

### Added
- Markdown can give a block an id or a class (#727). `## Overview {#overview .lead}` writes
  them onto the heading, so a table of contents can link into the page and a block can be
  styled. Only `id` and `class` are allowed; anything else in the braces is dropped
- A front page can offer an edit link in the admin bar (#732), so an administrator reading
  the page reaches its edit screen without going through the menu
- The media selector uploads without leaving it (#737). What was just uploaded is selected,
  so inserting a new image is one trip instead of two
- The content editor inserts several images at once (#743), in the order they were chosen

### Changed
- A file-stored front page is published through the admin (#555). Editing its file on the
  server used to change the public site at once, with no audit entry and no revision. The
  site now shows the last published version; a change made to the file is recorded in the
  audit log, listed on the edit screen with a diff, and goes live when someone with edit
  permission publishes it there. **This changes the behaviour of existing sites that store
  the front page as a file.** To keep the old behaviour, choose *Publish on file save* in
  *Front Page → Settings*: the site then follows the file, and each change is still taken in
  as a revision and recorded in the audit log
- Restoring a revision of a file-stored front page also writes its files back (#555). The
  restore used to change only the database, so the site kept showing the files it replaced
- The daily integrity scan also checks file-stored content, and the dashboard lists the
  content with file changes waiting to be published (#555)

- The media selector tells near-identical thumbnails apart (#721). Each tile now shows the
  whole image rather than a square crop, with the file name below it — shortened in the
  middle, because variants of one picture differ at the end — and its dimensions and size
- The media library shows the whole image too (#730), on the same reasoning
- Under *Publish on file save*, the parts that can carry a script wait to be published from
  the admin (#744). The custom CSS and JS, and the body of an HTML-editor page, are held;
  a Markdown or GUI body still goes live at once. Writing a script into the site stays an
  ADMIN-and-above capability on both paths, and a production site using that mode is warned
  on the dashboard
- The Japanese admin calls two-factor authentication 多要素認証 throughout (#709); it used
  three different words for it

### Fixed
- Sending a verification email from a member's security page is recorded in the audit log
  (#679). The action ends every session of the account, like a force logout, but left no
  entry; it now writes `email_verification_reset` with who sent it and how many sessions
  ended

- The media selector's page navigation stays in view (#729). It sat at the bottom of the
  scrolling grid, so with more than one page an author had to scroll to the end to find it
- The dashboard's site health cards link only where the member can act (#507)
- A refused extension install says why in words (#654), instead of showing the command's
  raw output, which could be empty or carry paths that belong in the log

### Plugin API — Added
- A shared layer for publishing file-stored content (#555):
  `App\Contracts\Content\PublishesFileContent`, `App\Enums\ContentPublishMode`,
  `App\Services\Content\FileContentPublisher`, `App\Services\Content\FileContentRegistry`,
  `App\Actions\Content\PublishFileContentAction`, `App\Support\Content\FileContentColumns` and
  the `<x-content.file-changes>` component, all `@api`. An extension that offers file storage
  adds the hash columns, implements the contract, registers its model and renders through the
  publisher to get the same publish modes as the front page. See
  `docs/development/file-content-publishing.md`
- `App\Contracts\Content\DeclaresScriptCapableParts` (#744), optional, for an owner to say
  which of its parts may carry a script. Without it the answer comes from the part's name


### Internal
- Core ships its own media factory, so the test suite no longer needs one from an installed
  extension (#722). A Dependabot run gets no repository secrets, so it fetched no extension
  and every test touching `Media::factory()` failed
- Dependency updates: vite 8.3.4, follow-redirects 1.16.1

## [0.1.18] — 2026-10-23

### Security
- The media listing endpoint behind the selector modal returned the whole `Media` model, so its
  response also carried the eager-loaded uploader's member record and the file's stored path. It
  now returns only the fields the selector renders. The uploader's record included that member's
  e-mail address and the state of their second factor, and the endpoint is reachable by any role
  with access to the media library. An advisory will be published separately

### Added
- The audit log records which factor authenticated a login (#713). Every path ended in the same
  `login` action, so the log could not tell a password-only session from one that went through a
  second factor. The login row now carries `auth_factor` — `password`, `passkey`,
  `password+email_code` or `password+recovery_code` — and omits it when nothing named one, as a
  console command or a test helper does

### Fixed
- The remember-me choice is honoured on passkey login (#711). The flag was hard-coded, so a
  member who deliberately left the box unticked still received a persistent cookie, which
  outlives the session by a long way
- A checkbox's checked state comes from its `checked` prop (#715). `<x-form-checkbox>` derived it
  from the submitted value, which defaults to `1`, so every checkbox rendered ticked and the
  `checked` prop could never make a difference. Visibly, the admin login screen's "remember me"
  box arrived ticked, which opts the member into a persistent login by default
- Development console logging no longer ships (#716). 37 `console.log` calls are gone from 15
  files, among them a load marker on every admin page, eight lines narrating an authentication in
  progress, and one that printed the server's response body during installation. `console.warn`
  and `console.error` are untouched — those report conditions

### Plugin API — Changed
- `<x-form-checkbox>`'s `checked` prop is now the only thing that decides the checked state, and
  `value` is emitted as the element's `value` attribute instead of being hard-coded to `1`
  (#715). A caller that passed `value` and relied on the box rendering ticked has to pass
  `checked` as well

### Internal
- Core changes are checked against the blog plugin in CI (#597). The plugin was in none of the
  three places that make core's CI aware of a plugin, so no core change had ever been checked
  against it

## [0.1.17] — 2026-10-21

### Changed
- The product is named Dixlase, not "Dixlase CMS" (#700). The one-word name is used wherever
  the product is named: the AGPL §13 source-code link title that appears on every page, the
  setup-required page served before the dependencies are installed, the configuration
  comments, `.env.example`, the READMEs, the installation and license documentation, and the
  security policy. "CMS" is kept where it says what Dixlase is, rather than as part of its
  name
- The descriptions open on what Dixlase is rather than where it comes from (#706). "from
  Japan" is gone from the READMEs, from `composer.json`'s description and from the
  `dixlase.json` manifest's own summary, each of which now reads as a plain statement of what
  the product is

## [0.1.16] — 2026-10-20

### Fixed
- A site installed in a language other than English serves its front end in that
  language. The installer synced `Site.name` but not `Site.primary_locale`, and the
  seeder set the locale from `config('app.locale')`, which at seed time still holds the
  pre-install `.env` value. So `dls_sites.primary_locale` stayed `en` and a guest saw
  English while the admin panel and the stored content were in the chosen language. The
  installer is the authority for this column, as it already is for the name, and both the
  web wizard and `dls:install` go through the same path (#684)

### Plugin API — Added
- `App\Contracts\PluginIntegration\ReadonlyRouteProviderInterface` (`@api`) and the
  `ReadonlyRoutes` facade. An extension declares which state-changing admin routes become
  read-only while a site runs in restricted (demo) mode by returning their route names and
  tagging itself on `plugin.capabilities`. Core aggregates every registered provider and
  falls back to its built-in list while none is registered, so nothing changes for a site
  that registers none. The demo middleware and the admin read-only cues now read one source
  of truth instead of a middleware constant and static calls (#691)

---

## [0.1.15] — 2026-10-20

### Added
- Administrators can list members' active admin sessions — device, IP address, when the
  session started and when it was last used — on a member's edit page and on a site-wide
  *Active sessions* page under Member Management, and end one session at a time. Ending a
  session also clears the member's remember-me token, so the device cannot sign straight back
  in; it is recorded as `session_destroyed`. Sessions are never identified by their id in the
  page, only by a keyed hash. Run `php artisan migrate` to add the `started_at` column; until
  then the start time shows as unknown (#674)
- *Delete All Keys* on the API settings screen deletes every API key of the site in one step,
  recorded as one `api_keys_revoked_all` audit row naming each key by id and name. Network keys
  shared with other sites are not touched (#674)
- `SECURITY.md` gains a "Revocation" section: what each action takes away, and that sessions
  and API keys are refused on the next request on every instance, with no cache in between
  (#674)

- An admin edit screen asks before it is left with unsaved changes — by a link, the back
  button, a reload or closing the tab. It covers every screen that saves through
  `<x-admin.save-button>`: the front page, the settings screens, and plugin editors such as
  pages and blog posts. Plugins need no change (#648)
- `dls:custom:diff` reports whether upstream has moved on since a `custom/` override was
  taken from it. A file under `custom/` replaces its upstream view wholesale, so a control
  added upstream later never reaches a site that overrides that view, and nothing said so.
  Comparing the two files says nothing, because an override always differs; `--record`
  therefore stores the upstream SHA-256 of each override in `custom/.overrides.json` as the
  baseline, and the command reports each one as current, upstream changed, upstream missing
  or no baseline, exiting non-zero for the middle two (#482)

### Fixed
- An audit row written through an action records who did it and to what. `AbstractAction`
  passed the actor and the target under the column names, which `AuditLog::log()` ignored,
  so every action-produced row had NULL `actor_type`, `actor_id`, `target_type` and
  `target_id`; only the display name was kept, and the actor's identity was missing from the
  hash chain. `AuditLog::log()` now also takes those four keys when no model is given, so a
  plugin whose target is not an Eloquent model is not dropped the same way. Rows written
  before this release are not backfilled (#546)
- An administrator signed in to the admin panel is let past the front IP allow list.
  `FrontIpFilter` tested `$member->is_admin`, which `Member` does not have, so the
  bypass never fired and an administrator off the list was refused like any visitor. It now
  lets a member signed in to the admin panel as ADMIN or SUPER_ADMIN past the allow list. The
  block list is no longer bypassed: it applies to everyone, administrators included (#588)
- Erasing a member's personal data no longer makes their audit rows fail verification. The
  erasure rewrote `ip_address`, which the record hash covers, so every chained row of that
  member was reported as tampered after a routine privacy request, and the erasure left no
  row of its own to explain it. The erasure now clears the address instead of hashing it,
  writes a `privacy_data_erased` row naming the operator and the subject by id, and marks
  each row it changed. Verification reports those rows as redacted — still checked for
  their place in the chain and the daily seal — and treats a row marked redacted with no
  recorded erasure behind it as tampering. If the erasure cannot be recorded, nothing is
  erased. Rows anonymised before this release still fail and are not backfilled (#478)
- Installing, creating or deleting a plugin or theme no longer writes a `!plugins/<Name>/`
  or `!themes/<Name>/` rule into core's tracked `.gitignore` or into `.git/info/exclude`.
  Each rule re-included one extension in core's git, so `git status` listed it and
  `git add -A` would have staged its files into core. `dls:sync-gitignore` and
  `dls:sync-git-exclude` now only remove such rules: run either one to preview, and add
  `--confirm` to write. The `--add-plugin` / `--add-theme` options do nothing (#626)
- Taking a sign-in method away from a member is recorded in the audit log. Forcing a member
  out, releasing a lockout, revoking one or all passkeys, revoking recovery codes and forcing
  every member out wrote no audit row, and neither did registering a passkey or issuing
  recovery codes on one's own profile. Each now writes one row naming who did it, the member
  it was done to and how many sessions or credentials it affected; a row for an operation on
  another member is recorded as a warning. The codes themselves are never recorded. New
  actions: `recovery_codes_generated`, `recovery_codes_revoked` (#475)
- The integrity documentation and screens no longer claim more than the code does. The
  file-integrity scan never covered `public/build/`, and the documentation now lists what it
  does not scan; the scan confirmation names its scope instead of "all core files". The
  baseline command is `dls:integrity:generate-baseline --force`, the tampering example calls
  `sendAdminNotification()`, and `INTEGRITY_SCAN_STARTED` / `INTEGRITY_SCAN_COMPLETED` are
  marked as not dispatched. The audit-log overview describes an unkeyed hash chain per row and
  a keyed daily seal per day — detection, not a guarantee. Japanese text calls the seal
  「日次封印」 throughout, where it said 署名 before (#543)
- An audit row is linked into the hash chain when it is written, instead of up to an hour
  later by `audit:integrity build`. Until then a row could be changed or removed before the
  chain covered it, and the chain built afterwards vouched for whatever it said. Writers are
  serialised by a one-row lock table, so concurrent requests produce one chain in id order;
  a row that cannot be linked is still written and `build` links it. The per-row hash stays
  unkeyed for now; the decision and its reasons are in the audit-log integrity document. The
  unused `AuditLog::logWithHashChain()` is removed. Run `php artisan migrate` to create the
  lock table; until then rows are written unchained as before (#629)
- The session cookie (and the `XSRF-TOKEN` cookie) is marked `Secure` on every HTTPS
  request, including one forwarded by a trusted proxy. When neither `SESSION_SECURE_COOKIE`
  nor `FORCE_SSL` was set, `config/session.php` fell back to an explicit `false`, so an HTTPS
  install sent both cookies without the flag. Unset, the flag now follows the request, and
  plain HTTP is unchanged; `FORCE_SSL=true` and an explicit `SESSION_SECURE_COOKIE` work as
  before. `SECURITY.md` gains a "Session cookie" section, including why the admin session is
  not given `SameSite=Strict` (#673)

- `dls:install:check` matches the current `members` schema. It reported `members_roles`, a
  table no migration creates, as missing, and listing the administrators threw on a `name`
  column that no longer exists; the exception was swallowed and the command still exited 0
  (#568)
- The media library's grid stays inside the main content area. `1fr` resolves through `auto`
  to an item's intrinsic minimum width, which for a card holding a long unbreakable filename
  is the filename's rendered width, so the columns together insisted on being wider than the
  content area: the page gained a horizontal scrollbar, and scrolling slid the content under
  the fixed sidebar (#606)
- An extension update is offered only when the release is actually newer. System > Updates,
  the dashboard badge and `dls:source:update --all` treated a recorded `available_version` as
  an update, and that value is left as it was when the files reach that version without the
  updater (a deploy, a manual pull). An extension already on the offered version was listed,
  counted and, with `--all`, "updated" — which deletes the directory before moving the
  release in, taking the nested `.git` with it (#469)
- Installing or updating an extension checks `requires.dixlase` and `requires.php`. Every
  manifest declares them, but only `requires.dixlase_api` was read, so an extension could be
  installed on a core or a PHP version it says it does not support (#473)
- `dls:plugin:uninstall` no longer prints `DEBUG:` lines at the default verbosity, and its
  closing hint names `dls:plugin:delete` instead of `plugin:delete`, which does not exist
  (#636)
- A core update no longer deletes a working front end's assets. `PublicAssetRelinker` deleted
  any real directory in a public asset slot before linking it to the extension's
  `resources/assets`, and `is_dir()` only says the target exists, not that it holds the build
  the page asks for. Where the real directory held the current build, the update replaced it
  with one whose asset URLs answer 404, and reported success (#479)
- A command that installs, enables, disables or uninstalls a plugin again boots no plugins, so
  a plugin that fails at boot cannot take down the very command that would disable or remove
  it. The check compared the command name against the names these commands had before the
  `dls:` prefix, so it had not matched since they were renamed (#646)
- Three console hints no longer tell the operator to run a command core does not have (#645)
- A double click on the installer's completion screen reaches the chosen destination. The
  second `POST /install/finalize` found the install already done and was sent to the front
  page like any other `/install` request on an installed site, ignoring `redirect_to`. The
  buttons also disable themselves on submit (#656)
- Uninstalling an extension writes its source linkage back to the extension directory, so the
  files left on disk remember where they came from. The row was dropped and nothing was
  written back, so the stale-download notice never returned for them and a reinstall was left
  without an update source (#485)
- Installing a download that is behind its source shows the update badge straight away. The
  install confirmation already said a newer release exists, but the row the install created
  carried no `available_version`, so the installed card showed nothing until the next update
  check — up to a day later with the default interval (#486)
- `POST /install/finalize` checks that `redirect_to` is on the request's host before following
  it. The repeated-finalize path has checked this since #656, while the controller followed
  the value as given, so the two paths handling the same completion-screen form behaved
  differently (#671)
- The two buttons on the installer's completion screen are 20px apart instead of 12px, so they
  no longer read as one block (#669)
- The media selector's search box and type filter work. `selector.js` read neither, so the
  list never changed, and the "document" type could not have matched anything: the repository
  filters by MIME prefix and no document MIME type starts with `document`. It now maps to the
  MIME types core files as documents, which repairs the same filter on the media list screen
  as well (#602)
- `dls:install` reaches the database named by `--db-host` from its first query. The core
  integrity check at the start of the run already reads a table, and the chosen settings were
  applied to the in-memory config only after `.env` had been written, so that first query went
  to `127.0.0.1` and the install failed whenever the database was elsewhere (#574)
- The front page renders the row that matches the request locale. The installer seeds one
  `main_content` row per shipped locale, and the controller took the first row by id with no
  language filter, so a site without a translation provider always showed the English row.
  With a provider bound the canonical row is still used, so multilingual sites are unaffected,
  and the page's custom CSS and JS now come from the same row as its HTML (#685)

### Plugin API — Added
- `App\Contracts\I18n\LocaleUrlRouting` (`@api`) answers whether front URLs on this site
  carry a leading locale segment. The extension that implements locale routing binds it in the
  container; a plugin that builds its own front URLs calls
  `LocaleHelper::localeUrlRoutingEnabled()`, which answers `false` when nothing is bound. A
  plugin that reads another extension's config key for this should move to the helper after
  the provider ships its binding, not before (#595)
- `App\Contracts\PluginIntegration\TranslationUiProviderInterface` (`@api`) and the
  `<x-admin.translate-button>` component. The provider returns the translation editor's URL
  for a content type and id, or `null` when it does not translate that type, and registers on
  the `plugin.capabilities` tag. The component links to the first provider that answers, and
  renders nothing for an unsaved record, with no provider installed, or when no provider
  handles the type, so an edit screen embeds it without a guard (#596)

### Plugin API — Deprecated
- `GitIgnoreHelper::addPluginExclusion()` / `addThemeExclusion()` and
  `GitExcludeHelper::addPluginExclusion()` / `addThemeExclusion()` are deprecated and
  do nothing; they return `true` so existing callers keep working. Stop calling them:
  core does not re-include extension directories in git any more. The `remove*()` and
  `syncAll()` methods now remove existing rules (#626)

## [0.1.14] — 2026-10-17

### Plugin API — Added
- Ten elements that plugins and themes already used are now listed in `PLUGIN-API.md`, so a
  reference to them is covered by the Plugin and Theme Exception: `AdminHelper`,
  `RevisionService`, `RevisionDiffPresenter`, `ContentEditorPresenter`, `load_plugin_assets()`,
  `@cspNonce`, the `front.ip` middleware, `custom.custom_files_dir`, the `plugin.capabilities` /
  `linkable.providers` / `localized-url.providers` tags, and the `themes::layouts.app` /
  `themes::layouts.preview` layouts. `ContentEditorPresenter`, `load_plugin_assets()` and
  `render_x_cloak_style()` gain their `@api` tags. Core's own translation keys and the
  `multilingual_content` block of `plugin.json` are recorded as not promised (#603, fixes #594)

### Fixed
- The media selector pages through the whole library. It showed only the 20 newest items, so
  "Insert image" in the content editor and every `x-media.picker` could not reach older media.
  It now has previous / next buttons and the page position, and the selection is kept while
  moving between pages. `openMediaSelector()` and the `media-selected` event are unchanged
  (#601, fixes #600)

## [0.1.13] — 2026-10-16

### Added
- The content editor has an "Insert image" button (#570). It opens the media library and puts
  the chosen item at the cursor: `![alt](path)` in Markdown, `<img … loading="lazy">` with its
  width and height in HTML and Blade, and a link for a file that is not an image. Paths are
  root-relative, so content survives a change of domain. `insertImage` turns it off

### Changed
- `<x-form-content-editor>` is the one content editor (#569). It can now carry a split-pane
  live preview, the CSS / JS tabs of the HTML editor, a fixed list of editor types, starter
  templates per language and file storage under one directory, each optional, and its Alpine
  data is the registered `contentEditor` component (CSP-ready). The Markdown, HTML and Blade
  editors share one field. The front page create and edit screens use it; their own
  `splitPaneEditor` and `frontPageCreate` components are gone. `<x-content-editor.storage-info>`
  talks to the editor through window events, so it works from a sidebar. The editor type cards
  fill the row whatever their number. Existing props keep working; `inlineMarkdownPreview`
  turns off the side-by-side Markdown view for a page with a preview of its own
- A single line break in Markdown renders as a line break (`<br>`) on the page, in the server
  preview and in the editor's browser preview (#584). Japanese text is written a clause per line,
  and CommonMark joined such lines into one run of text. Existing Markdown pages, front pages and
  plugin content now show their single line breaks

### Fixed
- Supported locale codes (`ja`, `en`) are reserved route slugs. They are the first segment of
  localized URLs, but a plugin's URL prefix or the admin URL could be set to one. A plugin
  that refused them on its own no longer needs to (#551)
- Database cleanup reads a plugin's entries from `config/admin/database-cleanup.php`, the
  place the documentation, `DeclaresVerifier` and `dls:plugin:permissions` all use. It read
  `config/database-cleanup.php`, so no plugin that followed the rules had its old rows
  cleaned up, and nothing said so. The old path is still read as a fallback (#550)
- Changing a role's access to an admin screen is recorded in the audit log. The role /
  permission matrix and the per-menu reset button wrote their overrides straight from the
  controller, so one of the few settings that changes what another account can do left no
  `audit_logs` row. Both paths now go through an action and record the effective values
  before and after, keyed by menu key, under `role_changed`. A save that changes nothing
  writes no row. The matrix is also validated before anything is written, so a form
  rejected for giving edit permission below view permission no longer leaves the values it
  rejected saved (#474)
- Creating, revoking and regenerating an API key is recorded in the audit log. The three
  operations wrote only to the `admin_activity` file log, which reads as "recorded" while
  the tamper-evident trail had nothing, and a key is a credential that can act on the site
  without a login. They now go through actions and write `api_key_created`,
  `api_key_revoked` and `api_key_regenerated`, naming the key by id and name and — for a
  regeneration — both the old and the new id. No key material (the plain key, its hash or
  its prefix) is ever put in the row. The file log stays as the request trace it always
  was. The unrouted duplicate `AdminApiSettingsController`, which carried the same gap, is
  deleted (#476)
- A confirmation modal that submits a form no longer stays in its saving state when the browser
  refuses the form, such as an empty required field (#580). The modal closes and the browser
  points at the field; a field in the collapsed right sidebar opens the sidebar first
- The editor type cards of the content editor stay on one row when the right sidebar narrows
  the editor (#582)
- A front page can see the member signed in to the admin panel (#585). The guard-aware session
  driver keeps the admin login in `members_sessions` and a front request's session in `sessions`
  under one cookie, so `auth('member')` was false on the front: the admin bar never appeared on a
  theme page, the maintenance banner never appeared, and the lockdown did not recognise them. The
  new `App\Services\Auth\SignedInMemberResolver` reads the member behind the shared session id.
  It is read-only, so the two session rows stay separate and the CSRF token still belongs to the
  row the page was rendered against

### Internal
- A core deploy that moves the bundled theme's lock no longer leaves the theme without its
  built assets. Composer installs the theme from an archive carrying neither `.git` nor the
  build output, and step 4-b restores only the `.git` half: `resources/assets/` is gitignored,
  so neither the archive nor the git checkout holds it. The re-adopt therefore reported
  success while every site served pages with no theme stylesheet or script tag at all — at
  200, and within a few hundred bytes of the normal size, so neither a status check nor a size
  check noticed. The deploy now restores the directory from the copy the theme's own deploy
  already keeps under `_shared/themes/`, the same way step 5 restores core's own build, and
  when there is no copy to restore from it says so and the run goes red rather than reporting
  a clean deploy (#539)
- The bundled theme moves to `v0.4.1`, which adds a CSP self-audit test and a manual
  trigger for its deploy workflow and changes no runtime code. `composer.lock` has to
  name the theme's newest release or the release build refuses to produce the ZIP

## [0.1.12] — 2026-10-14

### Fixed
- `.env.example` ends with a newline, so a setting appended to a copy of it with `>>`
  lands on its own line. Without it the setting continued the last line
  (`HSTS_PRELOAD=falseAPP_KEY=base64:…`). `CheckInstallationReady` reads the key with
  `/^APP_KEY=(.+)$/m`, so it found none — the file's own `APP_KEY=` line is empty and
  does not match either — generated a key and redirected the request to its own URL.
  Every official plugin and theme builds its CI `.env` that way, so the first HTTP
  request of each run was answered with a 302 to itself and checked nothing. An
  operator script that appends a setting to a fresh `.env` is affected the same way,
  and not only for `APP_KEY`. A unit test now pins the newline: `.editorconfig` has
  asked for it all along and did not keep it (#538)

### Internal
- A pull request that changes only Markdown or only `docs/` can be merged again. Two
  workflows produced required status checks from behind a `pull_request` path filter —
  `test.yml` (`Core Tests (PHP 8.3)`) and `generated-docs-drift.yml`
  (`Regenerate and compare`) — and GitHub matches required checks by name against what was
  reported for the head commit. A workflow a filter skips reports nothing at all, not
  "skipped, therefore passing", so the requirement was never satisfied and the pull request
  stayed pending for ever with every check that did run green. Both `pull_request` triggers
  now run unconditionally; their `push` triggers keep their filters, because no check is
  required there. The cost is one suite run on a documentation-only pull request (#561)

- The bundled-theme check now blocks before a release is published instead of failing after
  it. It used to run only inside the release build, which `release: published` triggers, so
  the earliest it could refuse was once the release was already public — and archives are
  attached only at that moment, so a refusal left a release that could never be given any.
  `v0.1.10` went out that way: no ZIP, a 404 on the static
  `releases/latest/download/dixlase-core.zip` link, and a one-line installer falling back to
  its Composer path. A new `Bundled Theme Lock` check now fails any pull request that changes
  `VERSION` while `composer.lock` names a theme release that is not the newest, and the
  release build warns and builds instead of refusing, because a theme one release behind is
  installable while no archive at all is not repairable. The check runs on every pull request
  with no path filter on purpose: a required check whose workflow a filter skips never
  reports, and branch protection then holds the pull request pending for ever. The release
  procedure gains the last-moment re-check and the theme-then-core ordering, because the
  window this does not close is small — 53 seconds, on the day it bit (#557)

- A deploy that moves the bundled theme's locked version no longer fails on a site whose
  theme directory is not group-writable, and a Composer failure no longer skips the rest
  of that site's deploy. Step 1 sets the group write bit on `themes/` after the ownership
  fix: the chown put the web group on the tree but never touched the mode, and the theme's
  own deploy rsyncs its built assets back to mode 755 every time it runs — so this is
  corrected on every deploy rather than once. When Composer fails anyway, the deploy
  records the failure and carries on through the theme re-adoption, the asset copy, the
  permission fixes and the cache clears, instead of aborting mid-replacement and leaving
  the site serving a half-deleted theme as an HTTP 200 with a tiny body. The cache clears
  tolerate a failure for the same reason: with a broken autoload they would otherwise take
  every site after this one down with them (#537)

## [0.1.11] — 2026-10-13

### Fixed
- The release carries its distribution archives again, and a new installation gets the
  theme's current release. The theme published `v0.4.0` 53 seconds before 0.1.10 was
  published, so `composer.lock` still named the theme's `v0.3.0` and the release build
  refused to ship a theme that is not the newest (#517). 0.1.10 was therefore published
  with no assets at all: the versioned ZIP, the `dixlase-core.zip` alias that the static
  `releases/latest/download/` link resolves to, and `checksums.sha256` all answered 404,
  and the one-line installer fell back to its Composer path, which fails outright on a
  host without Composer. `composer.lock` now names the theme's `v0.4.0`. 0.1.10 cannot be
  repaired in place, because archives are attached only when a release is published — so
  install this release instead of 0.1.10. Where that check runs, after publication rather
  than before the tag, is filed as #557

## [0.1.10] — 2026-10-13

### Fixed
- A theme can be linked to an extension source again after the one it came from was
  removed. Removing a source leaves its extensions unlinked, and `dls:theme:update` then
  told the operator to run `dls:theme:download`, which does not exist; a registered theme
  had no way back to a source. `dls:theme:install <directory> --force --source=<id>` now
  re-links it, and the update message names that command. `dls:theme:update` and
  `dls:plugin:update` also refuse with that advice, instead of stopping with a
  `TypeError`, when `source_id` names a source row that is gone, as it can after
  `extension_sources` was rebuilt outside its foreign key (#510)

- Ten `dls:` commands describe themselves again in `php artisan list` and `--help`. Five
  showed a translation key that exists in no language file
  (`command.theme_install.description` and the like, also in their argument help), two
  showed the `make:command` placeholder `Command description`, and three showed nothing,
  because they set the description after Symfony had already read it. A feature test now
  fails on any `dls:` command whose description is empty, a placeholder or a key (#509)

- `dls:theme:list` lists the installed themes again. It read `theme_settings`, the
  key/value store that holds the active theme id, instead of `themes`, so it stopped with
  `Undefined property: stdClass::$name` on any site with an active theme, and reported
  "no themes" on a site without one. It now shows each theme's directory, version and
  whether it is the active one (#508)

### Internal
- Every admin `GET` route core registers is opened in a feature test and asserted not to
  return 5xx, as both an ADMIN and an EDITOR. A page can pass its route and permission
  tests and still crash on open, because those do not run the request lifecycle —
  middleware, controller, view resolution, Blade compile — that a release regression
  surfaces in (#524)

## [0.1.9] — 2026-10-12

### Security
- Extension verification compares the manifest's `files` hashes before it resolves the
  signer's public key. The two halves answer different questions and only the signature
  needs a key, so a result reached without one now still reflects the files on disk, and
  `pending` narrows to its proper meaning: the files are intact but the signer could not
  be confirmed

### Fixed
- A new installation gets the theme's current release. Every delivery path — the one-line
  installer, the ZIP download, `composer create-project` — installs the version
  `composer.lock` records, and that lock had never moved since the theme's first release,
  so 0.1.7 and 0.1.8 shipped a theme from 2026-09-26. The lock now points at the theme's
  latest release, and a release build stops rather than ship an outdated one (#517)

### Internal
- `scripts/check-bundled-theme.php` compares the locked theme version against the theme's
  newest stable tag; `release.yml` runs it, with an opt-out for deliberately rebuilding an
  older tag. `docs/development/releasing.md` and its Japanese mirror describe the
  pre-release step (#517)

## [0.1.8] — 2026-10-12

### Added
- The extension rescan and the audit-log integrity check run on a schedule, and a status
  that gets worse — a health score dropping, a signature that stopped verifying, an audit
  chain that no longer validates — raises a banner in the admin that clears once it is
  resolved (#500)
- `dls:extensions:reconcile-versions` brings the version recorded for each installed
  plugin and theme back in line with its manifest on disk, and reports which ones moved.
  `--dry-run` reports the drift and exits non-zero, so it can be used as a check (#522)

### Changed
- **A production site is deployed from a published release, not from `main`.** The deploy
  workflow triggers on `release: published` and moves each site to that release's tag; it
  also accepts a manual run with a tag, which is how a specific version is placed
  deliberately. A merge to `main` no longer deploys anything (#529)
- Core carries one release workflow again. The second one triggered on every `v*` tag,
  failed on every tag it ran for, and would have created the GitHub release itself with
  `GITHUB_TOKEN` — which raises no `release: published` for anything else — so it had to go
  before the deploy could key on a release (#528)
- An extension installs into the directory its manifest names, instead of a name rebuilt
  from the slug. `dixlase-seo` reaching for `DixlaseSeo` on a case-sensitive filesystem is
  what this fixes (#503)
- `AuditableTrait` is deprecated. Audit entries are produced in the action layer only, so
  one operation can no longer be recorded twice or, worse, once from each of two places
  that disagree (#484)

### Plugin API — Changed
- `CspPolicyRegistry::addDirective()` and `addDirectives()` — and the directives a
  `CspPolicyProvider` returns — now drop sources that would weaken the site's policy
  (`'unsafe-inline'`, `'unsafe-eval'`, a bare `*`, `data:` in script-src, directives such as
  `frame-ancestors`, …) instead of adding them. Dropped values are logged and returned by
  the new `CspPolicyRegistry::getRejected()`. An extension that relied on one of them must
  load the resource from a concrete host or ask the operator to allow it in the CSP
  settings (#494)

### Plugin API — Deprecated
- `App\Traits\AuditableTrait` is deprecated and will be removed in v0.2.0. It wrote an
  audit entry from a model's `created` / `updated` / `deleted` events, and nothing in
  core, the official plugins or the themes ever used it — so two mechanisms appeared to
  audit a change while only one was wired up. Auditing goes through the Action layer:
  put the operation in an `App\Actions\AbstractAction` subclass and let `audit()` write
  the row, or call the `Audit` facade from a service an action invokes. A model that uses
  the trait and is also touched inside an action should wrap the save with
  `$model->withoutAudit(...)` until the trait is gone (#477)

### Fixed
- The version an extension records in the database is reconciled with its manifest. A deploy
  places files but installs nothing, so the recorded version stayed at whatever the install
  wrote — and that value decides whether the admin panel offers an update. A stale row
  therefore offered an update to a version that was already installed, and accepting it
  deletes the extension directory along with the nested `.git` a deploy owns. The
  reconciliation happens during a rescan, so the admin *Rescan* button, the daily schedule
  and a deploy all repair it, and a version that moves without an install is recorded in the
  audit log as a warning (#521, #522, #525)
- The deploy visits every production site and fails instead of skipping one it cannot
  resolve. Each site's layout — Docker installer or shared stack — is now resolved per site,
  which is what let a site go undeployed without the run going red (#516)
- A CSP source declared by an extension is validated before it reaches the policy, and a
  plugin's web routes are registered only on the sites where that plugin is enabled (#501)
- The health and signature gate that guards the admin screens applies to the CLI as well, so
  `dls:plugin:*` cannot enable or update an extension the admin panel would refuse (#498)
- A plugin's `autoload.files` entries are loaded only while the plugin is enabled. A disabled
  plugin's helper file was still required on every request, which turned a removed file into
  a fatal rather than a missing helper (#499)
- Every dangerous API call counts toward the health score, not only the first one found in a
  file (#497)
- The CLI's stale-download warning is translated instead of being emitted in English (#489)

### Documentation
- The plugin security documentation describes the checks the code actually performs (#496)

### Internal
- Core's test suite can build a usable `Member` on its own, without a plugin providing one
  (#512)
- CI no longer passes a secret as the checkout token (#506), the dead `COMPOSER_AUTH`
  plumbing is gone (#491), and the deploy no longer targets the signing-key site (#502)
- `source-map-js` 1.2.1 → 1.2.2 (#504)

## [0.1.7] — 2026-10-08

### Fixed
- In the front-page editor, a textarea resized by hand keeps its size, and the CSS and JS
  fields show the resize handle. Auto-grow still fits a field to its content until the
  operator resizes it (#463)

## [0.1.6] — 2026-10-08

### License
- The user documentation is also available under Creative Commons Attribution 4.0 (code
  examples in it also under CC0 1.0), and the AI assistant instruction files (`CLAUDE.md`
  and similar) under CC0 1.0, as alternatives to the AGPL. The covered files are listed in
  the new Part 2 of `LICENSE-EXCEPTIONS` (version 1.2). Legal and policy documents, source
  code and configuration stay under their current terms. `COPYRIGHT-POLICY`, `CLA` and the
  README say so as well (#460)

### Changed
- The release ZIP no longer contains `CLAUDE.md` / `CLAUDE.ja.md` or the internal notes under
  `resources/src/_csp-build-dryrun/` (#460)

### Fixed
- A theme's own admin screens are reachable again. Their routes were registered outside
  Laravel's `web` group, so `auth:member` saw no session, treated a signed-in operator as a
  guest and bounced them to the login screen, which sent them on to the dashboard. A theme's
  front routes had the same gap, latent only because no bundled theme ships a `routes/web.php`
  (#465)

## [0.1.5] — 2026-10-06

### Fixed
Closes the gaps in how plugin and theme updates and rollbacks are recorded and undone
(#457 – #459).
- Every extension update and rollback writes a version-history row and an audit entry,
  whichever path ran it: System → Updates, the rollback button on the Plugins and Themes
  screens, or the CLI. A failed update or rollback is audited as well, and runs started from
  the admin screens record who started them
- After an extension or core rollback, the version that was rolled back from is offered as
  an update again. It used to disappear until the next update check
- The extension update log (`storage/logs/extension-update.log`) keeps earlier runs instead
  of being overwritten by the next one
- An extension rollback undoes every migration the update added. It passed the batch number
  where a step count was expected, so an update that added several migrations was only
  partly undone

### Added
- A plugin or theme that was downloaded but not installed, and is older than the latest
  release on its source, is flagged in the list, in the install confirmation and by
  `dls:plugin:install` / `dls:theme:install`. The lookup is cached for 15 minutes

### Documentation
- `docs/development/plugins/updates-and-rollback.md`: what an extension update and a
  rollback do, and why update seeders are not undone

## [0.1.4] — 2026-10-02

### Security
Fixes for the residual findings of the pre-release security review on how extensions are
installed and updated, how backups are restored, and how signatures are trusted
(#440 – #446).
- Themes go through the same health gate as plugins. With a scan-required preset a theme is
  scanned before it is installed and refused if the check resolves to Blocked; switching to
  a Blocked theme is refused under every preset
- npm installs an extension's packages with `--ignore-scripts`, so the lifecycle scripts of
  its dependency tree no longer run at install time. The scanner reports install-time
  scripts in an extension's `package.json` as a dangerous API
- An extension update is scanned right after the new files are in place and before its
  migrations, seeders and build run. A Blocked version, or one that cannot be scanned, is
  rolled back
- An update downloads only from the extension's linked source; a failure there no longer
  falls through to other sources. The per-item and "update all" admin routes, which
  bypassed the update command, were removed (updates run from System → Updates)
- Restoring core source, plugins or themes from the admin screen — and undoing such a
  restore — runs in the background under maintenance mode instead of inside the web
  request, and re-syncs the extension autoloader afterwards
- The Authority key that signs the official extensions is pinned in core. A pinned key is
  never replaced by what the Authority returns, only pinned keys earn the "official" badge,
  and a cached key is no longer re-keyed by a later fetch
- A core update no longer falls back to the default-branch archive when the release lookup
  fails. The downloaded archive is checked against the release's `checksums.sha256` (attached
  from this release on), and the extracted `VERSION` must match the requested version;
  extension updates check the extracted manifest version the same way

### Fixed
- Uploading a theme ZIP or adding a theme from a source extracts it into `themes/`, where the
  theme list and the installer look. It used to land in `resources/views/themes/` and never
  showed up as installable

### Changed
- Repositories without a tagged release are no longer offered as an update from their
  default branch
- `dls:backup:restore` takes `--rollback-of=<restore id>` to undo a restore
- Signing an official extension with a new Authority key requires a core release that pins
  that key first

## [0.1.3] — 2026-10-01

### Security
Fixes for the seven findings of the security re-review of v0.1.0 (#437).
- A plugin ZIP whose `plugin.json` declares no `slug` no longer skips the pre-install scan
  gate. The slug is resolved the way `dls:plugin:install` records it, so with a
  scan-required preset an unscanned plugin is refused whatever its manifest says. A failed
  health check now blocks the install as well, and a ZIP that claims the slug of another
  plugin is refused when it is added, so it can no longer clear that plugin's scan records
- The member-roles screen no longer loads the PHP config files of plugins that were added
  but not installed (or of move-aside copies). Only installed plugins are read
- Raw HTML inside Markdown can now be escaped by the caller. Core's own front-page Markdown,
  which only ADMIN can author, is unchanged. DixlasePages 0.1.2 uses the escaped form for
  its pages, which editors below ADMIN may write
- The member delete confirmation escapes the member's display name
- Password resets and login alerts go to the confirmed email address; only the
  confirmation mail for an address change goes to the new, unconfirmed address. A password
  reset also cancels a pending address change
- A password reset ends every existing session of the account
- Theme admin routes are registered once, behind the `settings.themes.settings`
  permission. A second, ungated registration from `routes/admin.php` used to override it

### Fixed
- Installing the latest release of a plugin or theme asks GitHub for the release once
  instead of twice (one fewer API request per extension without a token)
- The Japanese GitHub rate-limit message no longer has a space between its two sentences

### Added
- Plugin API: `ContentPreviewService::render()` and `renderFromSlug()` take an optional
  `$allowRawHtml` argument (default `true`, the previous behaviour). Pass `false` to render
  raw HTML inside Markdown as text
- Plugin API: `PermissionRegistry::installedPluginDirectories()` lists the directories of
  installed plugins whose config files may be loaded

### Changed
- In a plugin card, a plugin without a `slug` in `plugin.json` is now scanned under the
  slug it will be installed with (e.g. `DixlaseFoo` → `dixlase-foo`, previously
  `dixlasefoo`). Rescan such a plugin once before installing it

## [0.1.2] — 2026-10-01

### Fixed
- A core update or rollback no longer shows the administrator running it a one-off error
  page while dependencies are swapped. The maintenance bypass is suspended for that window,
  so they see the same maintenance page as every visitor (#435)
- Sites with an enabled plugin no longer report a file integrity warning after every core
  update. `resources/src/common/css/dixlase-tailwind-plugin-sources.css`, which core rewrites
  on every plugin change, is excluded from the integrity check — including for baselines
  created before this release — so the post-update baseline refresh (#426) now runs on
  those sites too (#435)
- A core update or rollback no longer leaves the plugin Tailwind sources list reset to the
  release placeholder. Both now regenerate it, and `dls:theme:build` regenerates it before
  every build, so a theme build no longer drops classes used only by plugin content (#435)
- The GitHub rate-limit message shows when the limit resets in the site's display timezone
  (with the date when it is another day), no longer recommends a token, and is no longer
  wrapped in an English "Failed to download … from all sources" line on the download path
  (#435)

Fixes 1 and 2 run in the update code of the installed core, so they apply from the update
after v0.1.2; the update to v0.1.2 itself still runs the previous version's code.

## [0.1.1] — 2026-10-01

### Security
- Bump `league/commonmark` from 2.10.1 to 2.10.3 for two advisories that affect Markdown
  rendering (Pages, Inquiry and the content preview): a quadratic-time denial of service in
  the GitHub Flavored Markdown table extension
  ([GHSA-3q6v-r5mr-hxv8](https://github.com/advisories/GHSA-3q6v-r5mr-hxv8), high), and a
  `DisallowedRawHtml` bypass when a disallowed tag name ends the raw-HTML literal
  ([GHSA-97jj-33gv-5xf9](https://github.com/advisories/GHSA-97jj-33gv-5xf9), medium) (#433)

### Fixed
- Sites without a GitHub token no longer run out of the anonymous API limit (60 requests
  an hour per IP) while adding plugins and themes from the admin panel. Installing the five
  official plugins used to take 60–70 requests, so the third download failed with a bare
  "HTTP 403". Without a token, manifests and thumbnails are now read from
  `raw.githubusercontent.com` and release assets from their download URL on `github.com`,
  neither of which counts against the limit; the plugin and theme lists are cached for
  15 minutes (`EXTENSION_GITHUB_LIST_CACHE_TTL`). When the limit is reached, the admin
  panel says so and shows when it resets, instead of "HTTP 403" or an empty list. Sites
  with a token keep using the API as before (#432)

## [0.1.0] — 2026-10-01
The first public release of the Plugin API. This release defines the boundary that
plugins and themes can build on under the AGPL Plugin and Theme Exception (see `LICENSE`).
The boundary is published but not yet frozen — see *Versioning and the Plugin API* above.

### Requirements

- PHP `>= 8.3`
- Laravel 13

The bundled Docker runtime ships PHP 8.3. See `docs/requirements.md` for the full
environment matrix (database, web server, PHP extensions).

### Added

#### Plugin API surface (published)

- **Plugin Integration Contracts** under `App\Contracts\PluginIntegration\`:
  `LinkableInterface`, `LinkableProviderInterface`, `MenuProviderInterface`,
  `PreviewProviderInterface`, `PrivacyPolicyProviderInterface`,
  `SeoMetaProviderInterface`, `DashboardWidgetProviderInterface`,
  `DashboardNotificationProviderInterface`.
- **Plugin Integration DTOs** under `App\DTO\PluginIntegration\`:
  `LinkableDTO`, `MenuDTO`, `MenuItemDTO`, `PreviewDTO`, `PreviewFieldDTO`,
  `SearchQueryDTO`, `PaginatedResultDTO`, `SeoMetaDTO`, `DashboardWidgetDTO`,
  `DashboardNotificationDTO`.
- **Plugin Capability Contracts** under `App\Contracts\Plugin\`:
  `PluginCapabilityInterface`, `ApiResourceProviderInterface`,
  `ContentProviderCapableInterface`, `EditorCapableInterface`, `MailCapableInterface`,
  `SignatureVerifierInterface`, `PluginPermissionServiceInterface`.
- **Service Contracts** under `App\Contracts\` covering admin navigation, CSP policy,
  encryption, extension sources, file integrity, legal pages, logging, mail,
  route slugs, theme permissions, translations, two-factor authentication.
- **Repository Contracts** under `App\Contracts\Repositories\` for settings, media,
  plugins, themes.
- **Core event names**: `App\Events\DixlaseEvents` constants for backup, deploy,
  translation, plugin lifecycle, theme lifecycle, cache, maintenance, security,
  audit, and AI categories. The full list is enumerated in `PLUGIN-API.md` §9.8.
- **Blade components** for forms, UI, admin, content editor, security/auth,
  media, front-end. The full list is enumerated in `PLUGIN-API.md` §6.
- **Middleware groups** for plugin routes: `plugin`, `plugin.web`, `plugin.admin`,
  `plugin.api`, `plugin.api.public`.
- **Configuration structures** for plugin admin navigation, role permissions,
  database cleanup.

#### Zero-trust extension points (reserved with no-op defaults)

- `App\Contracts\Security\SecretProviderInterface` — pluggable secret-store backend
  (Vault / AWS KMS / GCP KMS). Default: `App\Services\Security\EnvSecretProvider`.
- `App\Contracts\Security\RiskEvaluatorInterface` — conditional-access risk scoring
  hook. Default: `App\Services\Security\LowRiskEvaluator` returns `RiskScore::low()`.
- `App\Contracts\Security\PolicyEvaluatorInterface` — ABAC hook for
  `PermissionService`. Default: `App\Services\Security\NullPolicyEvaluator` returns
  `null` and delegates to RBAC.
- `App\DTO\Security\LoginContext`, `App\DTO\Security\RiskScore` — support types.
- `App\Enums\AccessRiskLevel`, `App\Enums\PolicyDecision`.
- `auth.iap` / `auth.mtls` middleware aliases — reserved namespace; default
  implementations `abort(501)` until plugins replace them.

#### Audit, multisite, privacy, cache, and i18n foundations

- `App\Events\AuditLogCreated::SCHEMA_VERSION = 1` and `App\DTO\Audit\AuditLogPayload`
  — versioned audit-event payload shape for SIEM subscribers.
- `App\Contracts\Site\SiteContextInterface` and `App\Facades\SiteContext` —
  multisite resolution boundary; the `BelongsToSite` trait scopes models to the
  active site.
- `App\Contracts\PluginIntegration\PrivacyDataProviderInterface`,
  `App\DTO\PluginPrivacy\UserDataExportDTO`,
  `App\DTO\PluginPrivacy\UserDataDeletionDTO`, and
  `App\Enums\PluginPrivacy\DeletionMode` — GDPR right-to-access and
  right-to-be-forgotten contract for plugins that store personal data.
- `App\Support\Cache\CacheKey` and `App\Support\Cache\SiteScopedCacheKey` —
  conventionalised cache-key builders that prevent collisions across core /
  plugins / themes and partition by `site_id`.
- `App\Contracts\TranslationResolver`,
  `App\Contracts\I18n\MissingTranslationHandler`, and
  `App\Traits\TranslatableTrait` — content i18n hooks for plugins that supply
  translated rows.
- `App\Helpers\DateTimeHelper` and the `<x-ui-datetime>` Blade component —
  UTC-stored / `display_timezone`-rendered datetime API.
- `App\Events\DixlaseEvents::URL_SLUG_CHANGED` and `ADMIN_URL_CHANGED` —
  reserved hooks for redirect-class plugins; the `web` middleware group prepend
  slot is reserved exclusively for the same plugin class (see `PLUGIN-API.md` §7.5).

#### Stability infrastructure

- `PLUGIN-API.md` Stability Pledge section documenting the stability status, the
  change-notice process, the deprecation policy, and announcement channels.
- Service class naming convention table (`*Service` / `*Registry` / `*Manager` /
  `*Resolver`) in `PLUGIN-API.md` §9.
- Public identifier naming conventions frozen in `docs/development/naming.md`
  (API scopes, permission keys, event names, webhook event types, audit log
  actions, plugin capabilities, env / config keys).
- Migration immutability gate scaffolding: `php artisan dls:migration:lint`
  wired as a Tier 1 CI job. The lock file (`database/migration-lock.json`)
  is intentionally **not** committed during the Beta 1 → GA beta series so
  schema churn stays unblocked; the command exits 0 when no lock is
  present. The lock will be generated and committed just before the GA
  release tag (see `docs/operations/upgrading.md` and CLAUDE.md
  "Migration Editing Policy").
- `requires.dixlase: ^0.1.0` declared in all in-tree plugin `plugin.json` files.

#### Audit log integrity (operations)

- `audit:integrity verify` now verifies every daily seal (O(1) per day) plus the
  hash chain from the last verified record; `--all` re-verifies every row.
  `--date` and `--from` / `--to` keep their previous meaning.
- Site Health gains an **Audit Log Integrity** item (critical on detected
  tampering, warning when the hourly build or the daily seal stops running,
  recommendation when nothing was verified for 30 days).
- The web installer builds the hash chain once at completion.
- The audit log detail screen shows chain sequence, record hash, verification
  status and last verification time.
- `AUDIT_LOG_SECRET` is wired to `config('app.audit_log_secret')` as an optional
  dedicated HMAC key for the daily seals (falls back to `APP_KEY`).

#### Commands and installation

- `dls:install` installs Dixlase from the command line, running the same pipeline as
  the browser wizard. Settings come from options (`--site-name`, `--admin-email`,
  `--db=sqlite`, …), anything missing is prompted for, and passwords may be passed
  through `DIXLASE_ADMIN_PASSWORD` / `DIXLASE_DB_PASSWORD` / `DIXLASE_MAIL_PASSWORD`
  instead of the command line. A non-interactive run needs `--force`, because the
  default drops every table in the target database; `--preserve-data` migrates
  without dropping. The wizard's execution path moved to
  `App\Services\Install\InstallRunner` so both entry points share it. See
  *Installation Wizard*.
- `App\Multilingual\SiteTaglineProvider` joins the Plugin API surface. It supplies the
  primary-locale value for the core `site_tagline` setting, and extensions reference it by
  class name, so it is on the documented boundary for the plugin exception to cover that
  reference.
- `dls:schema:retire` drops schema objects that an earlier beta created and a later
  beta no longer uses: the `webauthn_credentials` table, and the table, column and
  `global_settings` marker rows left by the core-update verification fixtures. Only
  objects listed in the command are touched. It previews by default, applies with
  `--confirm`, warns when legacy passkey rows would be deleted, and writes an audit log
  entry (`schema_retired`). See *Upgrading* §4.5.1.

### Changes since the pre-release builds

Only relevant to a site that ran a pre-release build (the `v0.2.x` / `v0.3.x` verification builds, such as the brand and demo sites). A fresh v0.1.0 install already has everything below.

#### Changed

- **Removed:** `livewire/livewire` is no longer a dependency, and the two Livewire UI
  components leave the Plugin API surface (`x-ui-livewire-modal`,
  `x-ui-livewire-notification`). Nothing used them: the modal the admin panel renders is
  `x-ui-modal` (Alpine), no class extended `Livewire\Component`, no view called
  `@livewire(...)`, and no layout emitted `@livewireScripts`. They were left over from a
  2026-02-06 experiment reverted the next day. A plugin that wants Livewire can require it
  itself; core no longer ships it. Removed with them: `config/livewire.php`, the
  `@livewireScriptsWithoutNavigate` directive (its target view never existed, so calling it
  threw), and `livewire-notification.js` from the common bundle.
- The install wizard's completion screen puts the admin-panel button first and gives it
  the primary colour; both buttons are centred at the same width, and the URLs are not
  repeated under them (they are already on the screen in copy fields). Both buttons submit
  the same finalize form, so a mis-click finished the install and landed the operator on
  the front page — which reads exactly like the bug where an install completed but the
  admin panel was unreachable.
- `create_members_passkeys_table` is renumbered from `0001_01_01_000048` to `000023`, so
  it sorts with the other `members_*` tables, and the migrations it now precedes shift
  by one (`000023`–`000047` → `000024`–`000048`). Its foreign key to `members` now
  lives in `add_foreign_key_constraints`, like every other `members_*` table. Existing
  sites run `dls:migration:resync --prune --confirm` before `migrate`.
- **Passkeys now run on the official `laravel/passkeys` package.** `laragear/webauthn`
  was archived upstream (2026-05) and is removed, together with its composer patch and
  `cweagans/composer-patches`. Registration and login go through
  `App\Services\TwoFa\Passkeys\PasskeyCeremony`; `TwoFaPasskeyServiceInterface` keeps
  its method signatures, but the WebAuthn option arrays it returns are now the standard
  `PublicKeyCredential*OptionsJSON` shape (base64url binary fields).
- Admin member passkeys are stored in **`members_passkeys`** (replacing
  `webauthn_credentials`); the credential is kept as one JSON record with a COSE public
  key. Existing passkeys are not converted and must be registered again.
- `App\Models\WebAuthnCredential` is replaced by `App\Models\Passkey`
  (extends `Laravel\Passkeys\Passkey`). `Member` implements
  `Laravel\Passkeys\Contracts\PasskeyUser`; its Laragear methods
  (`webAuthnCredentials()`, `webAuthnId()`, `webAuthnData()`, `flushCredentials()`,
  `disableAllCredentials()`, `makeWebAuthnCredential()`) are removed — use
  `passkeys()` / `twoFaPasskeys()`.
- `config/webauthn.php` is removed. By default the RP ID is the request's host when that
  host is APP_URL's host or an active site's `host`, and APP_URL's host otherwise, so an
  arbitrary `Host` header can no longer choose the RP ID. Pin the RP ID and origins with
  `PASSKEYS_RP_ID` / `PASSKEYS_ALLOWED_ORIGINS` (see the `passkeys` section of
  `config/fortify.php`).

#### Fixed

- A successful core update or rollback now regenerates the file-integrity baseline, so the
  daily integrity scan no longer reports every file the release changed as tampering. It
  is regenerated only when the core files matched the baseline before the operation
  started; a tree that was already modified keeps its old baseline and keeps being
  reported. The regeneration is recorded as an `update` scan.
- `dls:core:verify` no longer calls an unsigned core a "development build": core releases
  are not signed yet, so it now says the core carries no signed manifest and cannot be
  checked against a signed release.
- Core updates and rollbacks now write to the audit log: `core_updated`,
  `core_update_failed` (including a preflight refusal), `core_rolled_back` and
  `core_rollback_failed`, with the member who started them, the from/to versions and the
  backup id. Before, only the version ledger recorded them — not the hash-chained log that
  `audit:integrity verify` protects.
- The official theme bundled in the release ZIP failed signature verification on every
  install: the release's exclude list, written for core, also stripped the theme's signed
  `CHANGELOG.md`, `CONTRIBUTING*`, `SECURITY.md`, `tests/`, `phpunit.xml` and its
  `.gitignore`. The release now copies each bundled theme as composer placed it, and
  fails the build if any file its signature lists is missing.
- `dls:theme:migrate`, `dls:theme:migrate:refresh`, `dls:theme:migrate:rollback` and
  `dls:theme:seed` accept the theme's slug again: they built the directory with
  `Str::studly()` alone, so `dixlase-onepage` looked for `DixlaseOnepage` instead of
  `DixlaseOnePage`. They now resolve the argument through the theme record first.
- A core update or rollback no longer replaces `public/` as a directory: its entries are
  swapped and the directory itself stays, so a built-in server (`php -S`, as the one-line
  installer runs it from `public/`) keeps working instead of failing every request with
  `Failed opening required '/index.php'` until it is restarted.
- A core update that removes a package failed on its first attempt: after `vendor/` was
  swapped, `view:cache` ran in the updater's own process, whose Blade extensions still
  came from the old `vendor/` (livewire/livewire), and failed on a file that was gone.
  After a `vendor/` swap the migrate, seed and cache steps now run in a new
  `php artisan` process; the core rollback clears its caches the same way.
- **`composer dump-autoload` never ran under PHP-FPM.** Core starts composer as
  `[PHP_BINARY, composer, …]`, and PHP_BINARY is only an interpreter when the running
  SAPI is CLI — under FPM it is the FPM binary, which ignores the script it is handed,
  prints its own usage on stdout and exits 64. Every autoload refresh core fires from a
  web request was therefore a silent no-op on FPM: installing a plugin or theme from the
  admin panel left the map untouched and its classes unresolvable, and a core update's
  re-sync did nothing. The interpreter is now resolved (`App\Support\Process\PhpBinary`)
  rather than assumed, and a failed run logs the command and stdout as well — composer
  and php-fpm both report there, so logging stderr alone said nothing.
- **A fresh install from the release ZIP booted without its extension autoload.**
  `composer.local.json` is generated and gitignored, so it was excluded from the ZIP;
  composer-merge-plugin reads it when Composer initialises, which is before core's
  pre-autoload-dump hook writes it, so the first `composer install` dumped an autoloader
  with no extension PSR-4 roots and nothing dumped again. The bundled theme's
  `ServiceProvider` was unresolvable and the front page answered 500 with
  `Call to undefined function dls_onepage_localized_setting()`. The ZIP now ships
  `composer.local.json`, and `scripts/verify-local-autoload.php` (wired into
  `post-autoload-dump`) dumps once more whenever the map is missing a root the manifest
  declares.
- A core rollback that swapped `vendor/` died at the cache-clear step with
  `include(.../ArtisanProcess.php): Failed to open stream`, and its own recovery then left
  the site answering 500. The class that starts the post-swap subprocess is newer than any
  release a rollback can restore, so resolving it after the source had been replaced read
  a file that was no longer there; the recovery put source, vendor and schema back but
  kept `bootstrap/cache/packages.php` as written for the rejected `vendor/`, so every
  request died on a provider that was gone. The launcher is now resolved and exercised
  before anything on disk is touched, a recovery deletes and rebuilds the
  package-discovery manifests, and both the update and the rollback ask a new process to
  boot the application — on success before the site is let back in, and after a recovery
  before it reports one. The same combination recurs on any rollback from a release that
  changed the update code, including `0.1.1` back to `0.1.0`.
- A failed core update now reverses the migrations it applied, before restoring the
  source. Before, the database kept the new schema, the next update recorded that schema
  as its starting point, and `dls:core:rollback` then had nothing to reverse.
- The admin rollback button did nothing right after a core update: its confirm modal was
  only rendered while something was left to update.
- `dls:core:update` ran `npm install` and `vite build` on every update, because the
  prebuilt-assets check did not look at core's own output directory,
  `public/assets/build`. The prebuilt assets in the release ZIP are now used as shipped.
- Installing a signed plugin or theme that ships no prebuilt assets made its signature
  invalid before it could be activated: the asset build ran `npm install`, which rewrites
  the signed `package-lock.json` in the local npm's format. The build now uses `npm ci`
  when a lock file is shipped (`npm install` only when there is none), in both the
  extension install / update commands and `dls:theme:build`.
- A failed extension asset build was invisible when the install ran from the admin panel:
  the npm output was discarded and the install reported success, leaving the extension
  without its JS / CSS. The failed step is now logged with the tail of npm's output, and
  the plugin and theme install screens show a warning with the command to retry. The
  admin flash message component (`x-ui-flash-message`) now renders `warning` messages,
  which it previously dropped.
- Admin passkey login sent the assertion in plain base64; it now uses base64url as
  WebAuthn requires.
- The passkey cleanup rule aged passkeys by registration date, so a passkey registered
  more than a year ago was deleted even if it had just been used; it only stayed
  harmless because its extra condition referenced a `last_used_at` column the old table
  lacked, which made the cleanup fail with an SQL error. It now ages passkeys by
  `last_used_at` (updated on every sign-in) and leaves never-used passkeys alone.
- The member edit screen built its passkey and recovery-code delete URLs with a hard-coded
  `admin/` prefix, so every delete returned 404 on installs with a custom admin path.
  They are now built from route names. Missing passkey messages on the profile and member
  screens (for example `admin/profile/common.passkey_deleted_all`) were added in both
  languages.

### Notes for plugin authors

- Plugins targeting the v0.1 line should declare
  `"requires": {"dixlase": "^0.1.0", "php": ">=8.3"}` in their `plugin.json`.
  `>=1.0.0` is not a valid Dixlase constraint for this line — it marks the
  extension incompatible with the 0.1.x releases.
- Internal classes not enumerated in `PLUGIN-API.md` (notably
  `App\Services\Plugin\PluginHealthScorer`, `App\DTO\Plugin\HealthScoreResult`, and
  similar implementation details) are **not** part of the Plugin API. They may
  change in any release without notice.
- `App\Services\Plugin\CoreSignatureVerifier` is intentionally left without `@api`;
  plugins should depend on `App\Contracts\Plugin\SignatureVerifierInterface` instead.

[0.1.19]: https://github.com/Dixlase/dixlase-core/releases/tag/v0.1.19
[0.1.18]: https://github.com/Dixlase/dixlase-core/releases/tag/v0.1.18
[0.1.17]: https://github.com/Dixlase/dixlase-core/releases/tag/v0.1.17
[0.1.0]: https://github.com/Dixlase/dixlase-core/releases/tag/v0.1.0
