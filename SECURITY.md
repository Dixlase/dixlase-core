# Security Policy

For Japanese, see [SECURITY.ja.md](./SECURITY.ja.md).

The Dixlase team takes security seriously. Dixlase is designed with a "security-first" philosophy, and we rely on our community and security researchers to help us maintain that standard.

## Supported Versions

Security updates are provided for the following versions:

| Version | Supported |
|---------|-----------|
| Latest stable release | ✅ |
| Previous stable release | ✅ (for 6 months after the next major release) |
| Older releases | ❌ |

During the early development phase, only the latest development version is supported. This section will be updated as stable releases become available.

## Reporting a Vulnerability

**Please do not report security vulnerabilities through public GitHub issues, discussions, or pull requests.**

### How to Report

You can submit a vulnerability report through either of the following private channels:

- **GitHub Private Vulnerability Reporting (preferred)** — [Open a security advisory](https://github.com/Dixlase/dixlase-core/security/advisories/new). Submissions are protected by HTTPS and visible only to maintainers.
- **Email:** security@dixlase.org

Please include as much of the following information as possible:

- Type of vulnerability (e.g., SQL injection, XSS, authentication bypass)
- Affected version(s) of Dixlase
- Step-by-step instructions to reproduce the issue
- Proof-of-concept code or screenshots (if applicable)
- Potential impact of the vulnerability
- Any suggested mitigation or fix

### PGP / GPG Encryption (Optional)

For highly sensitive reports, you may encrypt your report using our PGP key:

- **Fingerprint:** *(To be published)*
- **Public key:** *(To be published)*

The PGP key will be published on this page once generated. Until then, **GitHub Private Vulnerability Reporting** is the recommended encrypted alternative — submissions are protected by HTTPS and accessible only to maintainers. Email encryption is also acceptable if supported by your mail provider.

### Report Requirements

To be triaged, a vulnerability report must include:

- The **specific Dixlase version** (or commit hash) affected
- A **working proof of concept, or concrete step-by-step reproduction instructions**, demonstrating the vulnerability against actual Dixlase code
- The **impact**: what an attacker gains, and under what preconditions

Reports describing theoretical weaknesses without a reproduction path, or vulnerabilities in code paths that do not exist in Dixlase as written, are closed as invalid.

### Use of AI Tools in Security Reports

- If AI tools were used to identify, analyze, or describe the vulnerability, **disclose this in the report**. Disclosure does not lower the priority of a valid report — undisclosed AI use in an invalid one does affect how we handle future reports from the same source.
- **You must be able to answer follow-up questions about your report in your own words.** Reports whose authors cannot explain the vulnerability when asked are closed as invalid.
- **Raw, unverified output from automated scanners or AI tools is not accepted** as a vulnerability report. A human must have verified the finding against Dixlase's actual code before reporting.

### No Bug Bounty

Dixlase does not currently operate a bug bounty program, and no monetary reward is offered for vulnerability reports. Valid reports are credited in release notes and security advisories (unless you prefer to remain anonymous). We deeply appreciate responsible disclosure — recognition is the form our gratitude currently takes.

## What to Expect

We aim to acknowledge all security reports promptly and handle them responsibly, within the response targets below.

Our process is as follows:

1. **Acknowledgment** — We confirm receipt once we have seen the report
2. **Initial Assessment** — We reproduce the issue and assess impact and severity
3. **Remediation Plan** — For confirmed issues, we develop a fix strategy
4. **Patch Release** — We release a patch as promptly as severity and complexity allow
5. **Public Disclosure** — Coordinated with the reporter, after the patch is available

For critical vulnerabilities actively exploited in the wild, we will work to release a patch as quickly as possible.

### Response targets

We are a small team, so these are targets rather than guarantees. "Business days" are Japanese
business days (JST, excluding Japanese public holidays and 29 December – 3 January).

| Stage | Target |
| --- | --- |
| Acknowledgment of your report | within 3 business days |
| Initial assessment (valid or not, and severity) | within 10 business days |
| Status updates while we work on a fix | at least every 14 days |
| Fix for a confirmed vulnerability | Critical: 7 days · High: 30 days · Medium: 90 days · Low: next regular release |
| Public disclosure | coordinated with you once the fix is released; by default no later than 90 days after the report |

Severity is rated with CVSS v3.1. If you have not received an acknowledgment within 3 business days,
please follow up through the other reporting channel.

## Responsible Disclosure Policy

We practice coordinated disclosure:

1. Report the vulnerability privately to us via the channels above
2. We confirm receipt and begin investigation
3. We develop, test, and release a patch
4. We publicly disclose the vulnerability after the patch is available, giving users time to update
5. We credit the reporter in our security advisory (unless the reporter wishes to remain anonymous)

Why a non-disclosure period exists at all, and where its limits lie, is set out under the transparency pillar of the [Pillars Guidelines](./PILLARS.md). This document stays authoritative for the procedure and the targets above.

## Plugin Security Model

Dixlase manages plugin and theme risk through a **defense-in-depth model**, not a runtime sandbox. We are explicit about this distinction so that operators, plugin authors, and security researchers can evaluate the actual security posture without ambiguity.

### What Dixlase provides

The following layers are combined to reduce plugin risk:

1. **Capability declarations** — every plugin must declare its required permissions in `plugin.json` (`database`, `storage`, `settings`, `members`, `mail`, `content`, `system`).
2. **Static analysis** — at install / scan time, Dixlase compares declared permissions against actual code patterns (e.g. `DangerousApiPattern`, `DatabaseDetectionPattern`) and detects undeclared usage and dangerous-API calls (`exec`, `eval`, etc.).
3. **Signature verification** — Ed25519-based verification of plugin authenticity through `SignatureVerifierInterface`.
4. **Health scoring** — every plugin receives a 0–100 score derived from signature, declared-permission consistency, CSP compliance, and dangerous-API detection. Enabling is **Blocked** only when the extension security preset requires a signature and the plugin has no verified signature, or when its health status is above the preset's maximum; otherwise the score decides between `Allowed`, `Warning` and `Acknowledge`. Themes are scored and gated the same way.
5. **Distribution-source provenance** — official sources are declared and may be cryptographically signed; plugin downloads pass through `ExtensionSourceManager`.
6. **Convention-based separation** — namespaces (`Plugins\<Name>\*`) and table prefixes (`dls_plg_{slug}_*`) keep plugin code and data identifiable; core tables are read-only by convention.
7. **Operational controls** — the per-site activation table lets operators disable a plugin without uninstalling it. Plugin safe mode (`?safe=plugins`, `BlockPluginRoutes`) is a recovery aid, not a kill switch: for the operator's session it blocks routes served by plugin controllers, while plugin service providers still load.

### What Dixlase does NOT provide

We want to be unambiguous about the gaps so that operators do not over-trust the model:

- **No process-, OS-, VM-, or language-runtime-level isolation.** Plugins execute in-process within the same PHP-FPM worker as the core. A plugin that ignores Dixlase conventions and calls a core class directly will succeed at runtime; the violation is detected by static scanning at install time, not blocked at execution time.
- **No memory isolation** between plugin code and core code.
- **Filesystem and network access are not jailed** by default — only declared via `plugin.json` and detected by static analysis.
- **No CPU / memory quotas** on plugin code execution.
- **Capability checks run at a handful of core call sites**, not at a global interceptor. Today that is the plugin-capability resolver and the privacy export / erase paths; `PluginPermissionService::enforce()` itself is not yet called anywhere.
- **Declared permissions are inputs to scanning and scoring, not runtime switches.** A plugin that does not declare `system.register_commands` still gets its Artisan commands registered; the mismatch lowers the health score instead of blocking the registration.
- **The health score gates install, enable, theme switch and update, not execution.** Once a plugin is enabled, nothing re-evaluates it per request.

These limitations are inherent to single-process PHP CMSs and apply equally to WordPress, Drupal, and other Laravel-based CMSs. They are not unique gaps in Dixlase.

### Forward direction

We will explore a range of approaches over future releases and progressively strengthen plugin isolation. Candidates under consideration include subprocess-level separation with `disable_functions` / `open_basedir` restrictions, and language-runtime-level isolation via WebAssembly. We are intentionally not pre-committing to a specific implementation path until the relevant ecosystems (e.g. `wasmer-php`, WASI Component Model) reach production readiness.

Two points of honesty about that direction:

- **Subprocess-level separation would be a mitigation, not isolation.** It narrows what a compromised plugin can reach; it does not make plugin code untrusted-safe, and we will not describe it as sandboxing if we ship it.
- **A runtime only constrains code that runs inside it.** Isolating plugins through WebAssembly means plugin code executing inside the runtime and reaching the core only through host functions — a different plugin format, not a change that could be applied to today's PHP plugins.

The nearer-term work is therefore to make the declared model true: widen the core APIs that plugins must go through, and enforce the declarations at those boundaries.

### Operational guidance

For operators running Dixlase in security-sensitive environments:

- Enable the **"Require signed plugins"** option in **Admin → Settings → Security → Extensions**.
- Set the plugin / theme **maximum health-level** to the strictest tier acceptable for your deployment.
- Install plugins only from sources you trust; the static scanner is a safety net, not a guarantee.
- Subscribe to security advisories for the plugins you install (each plugin maintainer is responsible for their own advisories).

## Reverse-proxy / IAP deployment

Dixlase reads `X-Forwarded-*` headers only from upstream IPs declared in `TRUSTED_PROXIES`. This is security-critical: if an untrusted IP is allowed to set `X-Forwarded-For`, an attacker on the public internet can spoof their source IP and bypass admin IP allow-lists.

### Default posture

Out of the box, `TRUSTED_PROXIES` is **unset** and Dixlase trusts no proxies. `$request->ip()` returns the actual TCP source. Forwarded headers from any upstream are ignored. This is the safe default for operators running Dixlase on a public IP without a reverse proxy.

### Required configuration when running behind a proxy / CDN / IAP

If Dixlase is deployed behind any of:

- A CDN (Cloudflare, Cloudfront, Fastly, …)
- A reverse proxy (Nginx, Traefik, Envoy, HAProxy, …)
- An Identity-Aware Proxy (Cloudflare Access, Google IAP, Pomerium, Zscaler, …)
- A managed load balancer (AWS ALB, GCP HTTPS LB, …)

…you **must** populate `TRUSTED_PROXIES` in `.env` with the upstream IPs or CIDR ranges. Otherwise:

- `$request->ip()` returns the upstream's IP, not the real client IP.
- HTTPS detection (`FORCE_SSL`, `HSTS`, secure cookies) breaks because `X-Forwarded-Proto` is ignored.
- Admin IP allow-lists become a no-op (every request looks like it comes from the same upstream).
- Audit logs lose source-IP fidelity.

### Worked example: Cloudflare

Cloudflare publishes its IP ranges at <https://www.cloudflare.com/ips/>. As of writing the IPv4 list is:

```
TRUSTED_PROXIES=173.245.48.0/20,103.21.244.0/22,103.22.200.0/22,103.31.4.0/22,141.101.64.0/18,108.162.192.0/18,190.93.240.0/20,188.114.96.0/20,197.234.240.0/22,198.41.128.0/17,162.158.0.0/15,104.16.0.0/13,104.24.0.0/14,172.64.0.0/13,131.0.72.0/22
```

Operators should source the current list from Cloudflare directly and refresh on a cadence (Cloudflare adds ranges occasionally).

### Worked example: single internal reverse proxy

Single Nginx in front of Dixlase, running on `10.0.0.5`:

```
TRUSTED_PROXIES=10.0.0.5
```

Or trust the whole internal subnet:

```
TRUSTED_PROXIES=10.0.0.0/8
```

### `*` is for development only

`TRUSTED_PROXIES=*` disables the upstream authenticity check and trusts forwarded headers from any source. This is acceptable in local Docker development where every reachable upstream is the operator's machine, but **never** in a deployment exposed to a network the operator does not control.

### Admin IP allow-list is supplementary

The admin IP allow-list (`Admin → Settings → Security → IP`) is a defense-in-depth layer, not a sole admin protection. Even with `TRUSTED_PROXIES` correctly set, IP allow-listing is brittle (mobile networks, ISP NAT, working from a new location). The recommended deployment pattern is:

1. Identity-Aware Proxy (Cloudflare Access, Google IAP, …) as the primary admin gate.
2. Strong authentication (WebAuthn / TOTP) inside Dixlase as the second gate.
3. IP allow-list as an additional optional layer for high-risk environments.

A separate `docs/operations/iap.md` operator guide will be published as IAP integration plugins land in v0.2+. Until then the configuration above is sufficient.

## HSTS posture

`Strict-Transport-Security` (HSTS) tells browsers to refuse plain-HTTP connections to the host for `max-age` seconds. The directive is **cached client-side** and cannot be revoked from the server: an HSTS misstep (wrong cert, an HTTP-only subdomain, a CDN-vs-origin mismatch) makes the host unreachable for visitors whose browser cached the directive until the cache expires. The `preload` flavour is worse — removal requires submission to a Chromium-maintained list and propagation takes weeks.

Dixlase therefore ships with HSTS **off** by default and gates every escalation step behind explicit operator opt-in.

### Default (recommended for beta / first deploy)

```
HSTS_MAX_AGE=0
HSTS_INCLUDE_SUBDOMAINS=false
HSTS_PRELOAD=false
```

The `Strict-Transport-Security` header is not emitted. `FORCE_SSL=true` still redirects HTTP to HTTPS via 301; HSTS is the *additional* commitment that browsers should not even try HTTP for the configured duration.

### Recommended escalation path

Move only one step at a time. Verify on a real browser (not curl) at every step. The cache TTL at the previous step bounds your recovery window if the next step misfires.

| Step | When | `HSTS_MAX_AGE` | `INCLUDE_SUBDOMAINS` | `PRELOAD` | Notes |
|---|---|---|---|---|---|
| 1 | Beta / first deploy | `0` | `false` | `false` | HSTS header not sent at all. |
| 2 | HTTPS confirmed working | `300` (5 min) | `false` | `false` | Mistakes recoverable within minutes. |
| 3 | ~1 day stable at step 2 | `86400` (1 day) | `false` | `false` | First "real" HSTS commitment. |
| 4 | ~1 week stable at step 3 | `31536000` (1 year) | `false` | `false` | Standard production posture. |
| 5 | Every subdomain proven HTTPS | `31536000` | `true` | `false` | Locks every `*.example.com` to HTTPS. |
| 6 | Mature operations only | `31536000` | `true` | `true` | + submit to <https://hstspreload.org>. **Effectively irreversible.** |

### Things that go wrong without escalation

- **Cert renewal failure on a subdomain.** Visitors whose browser cached HSTS for the parent domain (with `includeSubDomains`) cannot reach the subdomain by HTTPS *or* HTTP until the cert is fixed. Without HSTS, they would have gotten a "click through" warning page.
- **CDN switch.** New CDN serves a different cert chain. Browsers reject. Recovery time = `max-age`.
- **Compliance review fails on `preload`.** Once the host is on the preload list, removal is a multi-week submission process. There is no "revert".

### Required when behind a reverse proxy / IAP

HSTS is only emitted on responses Dixlase recognises as HTTPS. When deployed behind a TLS-terminating proxy that forwards HTTP to Dixlase, `TRUSTED_PROXIES` must include the proxy so `X-Forwarded-Proto` is honoured (see "Reverse-proxy / IAP deployment" above). Otherwise Dixlase sees HTTP and skips the header even when the user-facing connection is HTTPS.

## Session cookie

| Attribute | Default | Set with |
|---|---|---|
| `Secure` | Follows the request: set on every HTTPS request (including one forwarded by a trusted proxy), not set on plain HTTP. Always set when `FORCE_SSL=true` | `SESSION_SECURE_COOKIE` (an explicit value wins over both) |
| `HttpOnly` | On | `SESSION_HTTP_ONLY` |
| `SameSite` | `Lax` | `SESSION_SAME_SITE` |
| Lifetime | Ends after `SESSION_LIFETIME` minutes without a request (120); kept when the browser closes | `SESSION_LIFETIME`, `SESSION_EXPIRE_ON_CLOSE` |

The `XSRF-TOKEN` cookie follows the same `Secure` rule. A forwarded scheme counts only from a proxy listed in `TRUSTED_PROXIES` (see "Reverse-proxy / IAP deployment").

### The admin session shares the cookie

The admin panel and the front site use **one** session cookie. The server keeps the two sessions apart, but the browser sees a single cookie, so any attribute chosen for the admin applies to the front as well. That decides the two stricter options:

- **`SameSite=Strict` is not the default.** A browser does not send a `Strict` cookie on the first request after following a link from another site, so a signed-in member who opens the site from an email or a search result would arrive signed out. An operator who accepts that can set `SESSION_SAME_SITE=strict`.
- **Ending the session when the browser closes is not the default.** Browsers that restore the previous session keep such cookies anyway, so the guarantee is weak; the idle lifetime is the control. An operator can set `SESSION_EXPIRE_ON_CLOSE=true`.

Both can be revisited if the admin panel gets a cookie of its own. Against a stolen admin session, the control is re-authentication before sensitive operations (see "Re-authentication for sensitive operations" below).

## Revocation

What an administrator can take away, and how fast it takes effect:

| Action | Where | Effect |
|---|---|---|
| End one session | Member Management → *Active sessions*, or a member's edit page | Deletes that session and clears the member's remember-me token, so the device cannot sign straight back in. The member's other sessions stay signed in, but their remember-me cookies stop working |
| Force logout of a member | A member's edit page | Deletes every session of that member and clears their remember-me token |
| Force logout of all members | Member Management | The same for every member at or below your role, except yourself |
| Change a password | Your own profile, or a member's edit page | Deletes every other session of that member and clears their remember-me token. When you change your own password, the session you are using goes on under a new session ID, so a copy of its cookie stops working too |
| Send a verification email | A member's edit page | Marks the member's address unconfirmed and deletes every session of that member. Their remember-me token is kept, but the admin panel stays closed to them until they confirm the address again |
| Delete one API key / all API keys | Global Settings → System → API Management | Deletes the key rows of this site. Network keys (shared by several sites, created with `dls:api:create-network-key`) are not touched; there is no screen or command to delete them yet |

**It takes effect on the next request, on every instance.** Admin sessions are stored in the database on an installed site (the session driver is set per request, whatever `SESSION_DRIVER` says), and API keys are looked up in the database on every request. Neither goes through a cache, so there is no grace period: any instance that shares the database refuses a revoked session or key at once. A browser that is mid-request finishes that request.

Each action writes an audit row: `session_destroyed`, `forced_logout`, `email_verification_reset`, `api_key_revoked` or `api_keys_revoked_all`. Rows name sessions by a keyed hash and keys by id and name — never by the session id or key material. A password change writes one `session_destroyed` row with the number of sessions it ended, when there were any.

**A changed email address is reported to the previous one.** The notice says when and from which IP address the change was made, and what to do if it was not you. It is sent whether the change waits for the new address to be confirmed or applies at once, and from a member's edit page as well as from the profile. It is sent even where the mail server has not been tested, so it can only arrive if that server works; a failure to send is logged and does not stop the change.

## Re-authentication for sensitive operations

A session cookie alone is not enough for the operations that change how the site or its members are protected. Before one of them, the admin panel asks the member to confirm their **password** or one of their **passkeys**. A confirmation lasts **15 minutes** in that session by default, counted from the confirmation; signing in does not count as one. The operator can choose between 5 and 180 minutes on the security settings screen (**Session**), which wins over `ADMIN_RECENT_AUTH_MINUTES`. Re-authentication cannot be turned off.

| Setting | Default | Set with |
|---|---|---|
| How long a confirmation lasts | 15 minutes (5–180) | Security settings → Session, or `ADMIN_RECENT_AUTH_MINUTES` |
| Wrong passwords or failed passkeys before the session is ended | 5 | `security.recent_auth.max_attempts` |

**What asks for it:** changing your own password, email address and other basic details, two-factor settings, passkeys or recovery codes; creating, editing or deleting a member, changing their role or credentials, or the role permissions; exporting or erasing a member's personal data; the admin URL, mail server and admin mode settings; every security setting and the file-integrity baseline; installing, uploading, enabling, disabling, uninstalling, deleting or rolling back a plugin or theme, and switching the theme; API settings and creating or regenerating an API key; applying or rolling back an update; downloading, restoring, rolling back or deleting a backup and changing the backup schedule; database cleanup; downloading or clearing log files, and exporting or cleaning up the audit log. The list is pinned by `tests/Feature/Admin/Auth/RecentAuthenticationTest.php`.

**What does not:** ending sessions, forcing a logout and deleting API keys (see "Revocation"). They are what an administrator reaches for during an incident, and they lock an intruder out rather than in.

**How it behaves.** The admin panel asks in a modal on the page itself. Before a form is submitted or a guarded download is followed, the page asks the server whether the operation needs a confirmation; when it does, the modal asks for the password or a passkey, and the operation then goes ahead as the member started it. A script request that gets `423` opens the same modal and is sent once more afterwards. Nothing is kept or replayed by the server: what goes ahead is the member's own submission, from their browser. Cancelling the modal sends nothing.

Without the admin scripts, the server's own flow applies: a page is sent to the confirmation screen and comes back to itself; a form submission brings the member back to the page the form was on, to submit it again; and a script request gets `423` with the confirmation URL in the `X-Dixlase-Recent-Auth` header. A member with neither a password nor a usable passkey cannot confirm, and is told to set a password first.

**After too many failures the session ends.** A session that cannot answer for its own member is treated as one that is not theirs. Each step writes an audit row: `step_up_auth_required`, `step_up_auth_completed` (with the factor used) and `step_up_auth_failed` (with the attempt count, and whether the session was ended).

## Scope

### In Scope

- The Dixlase core (this repository)
- Official Dixlase-maintained plugins and themes
- Dixlase infrastructure (dixlase.org and related official domains)

### Out of Scope

- Third-party plugins and themes not maintained by exc-D inc.
- User-deployed instances of Dixlase (we may help mediate, but the instance operator is responsible)
- Issues in dependencies already disclosed and patched upstream
- Social engineering attacks against Dixlase staff or users
- Physical security issues
- Denial-of-service attacks via resource exhaustion (without a novel vulnerability)

## Safe Harbor for Security Research

Dixlase supports good-faith security research. We will not pursue legal action against researchers who:

- Make a good-faith effort to avoid privacy violations, data destruction, and service disruption
- Only interact with accounts they own or have explicit permission to access
- Do not exploit vulnerabilities beyond what is necessary to confirm their existence
- Do not publicly disclose vulnerabilities before we have had a reasonable opportunity to respond
- Comply with all applicable laws

## Recognition

With the reporter's permission, we will publicly credit those who responsibly disclose security vulnerabilities in:

- The security advisory for the vulnerability
- Our project's security acknowledgments page *(to be published)*
- Release notes for the patched version

## Security Updates

To stay informed about security updates:

- Watch this repository for security advisories on GitHub
- Follow the Dixlase official channels (linked in [README.md](./README.md))
- Subscribe to the security mailing list *(to be launched)*

## Contact

For general security questions (non-vulnerability-related):

- Email: security@dixlase.org
- Website: https://dixlase.org/security *(planned)*

---

Thank you for helping keep Dixlase and its users safe.
