# Audit Log Integrity (Hash Chain)

## Overview

Dixlase layers two mechanisms over the audit log to **detect** tampering. They do not prevent it, and they do not guarantee anything.

- **A hash chain per row (keyed).** Each row carries an HMAC-SHA256 (`record_hash`) over 13 fields and the previous row's hash, keyed with the site's integrity key (`INTEGRITY_KEY`). A row that is rewritten cannot be re-hashed without the key. Rows written before the key was set carry a plain SHA-256 and keep verifying as such (see "Integrity Key").
- **A daily seal per day (keyed).** For each completed day, an HMAC-SHA256 is recorded over the day's count, first and last row and last row's hash, keyed with the integrity key as well. Seals made before the key was set keep their old key (`AUDIT_LOG_SECRET`, or `APP_KEY` when that is unset).

Both live in the same database as the audit log. A row is linked into the chain in the same transaction that writes it (see "When a Row Is Linked"). Seals are created automatically every day and verification runs daily on the schedule; the full pass that re-hashes every row is run by hand. See "Security Considerations" for what this can and cannot prove.

## When a Row Is Linked (Design Decisions)

Recorded for #629.

**A row is linked when it is written.** `AuditLog::log()` inserts the row and links
it after the current chain head in one transaction. Writers are serialised by a
one-row lock table (`audit_log_chain_lock`): each writer updates that row first, so
the next writer waits until the transaction ends. The insert happens under the lock
as well, because verification walks the chain in id order and a writer that is still
waiting has not taken an id yet.

- Rows still waiting from before the upgrade, or from a failed link, are linked first,
  oldest first, up to 100 per write. With a longer backlog the new row waits too, and
  `dls:audit:integrity build` links them all in order.
- If linking fails, the row is still written, unchained, and the hourly
  `dls:audit:integrity build` links it. An audit row is never dropped to keep the chain
  tidy.
- A row that has an id below the chain head and is still unchained cannot be linked
  without breaking the order. It is left unchained, and `build` reports it as
  remaining.
- The cost is one extra update and two locking reads per audited operation, and
  audited operations queue on the lock. When the caller already holds a transaction,
  the lock is held until that transaction ends.

The alternatives were a shorter batch interval, which keeps a window, and linking only
high-severity rows on write, which leaves two paths that must agree.

**The per-row hash is keyed, with rotation (#665).** #629 left it unkeyed because
keying without rotation would make the first key change look like tampering. Rows and
seals now record the key version that signed them, and verification accepts every
version still configured, so a key can be replaced without past rows or seals failing.

**What this claims.** The chain and the seal detect changes made **in the database**.
Code running inside the application process can write rows through the same path and
reads the same key, so a full compromise of the application is out of scope.

## Integrity Key

One secret in `.env` keys the chain and the seals:

```dotenv
INTEGRITY_KEY=3:base64:...            # the current key: signs new rows and seals
INTEGRITY_PREVIOUS_KEYS=2:base64:...  # earlier keys, comma separated: verify only
```

Each entry is `<version>:base64:<key>`, with a version of 2 or more and at least 32
bytes of key. The chain, the seals and the key epochs (below) each use their own key,
derived from that secret with HKDF.

The same key also seals two files core trusts outside the database: the
[file-integrity baseline](../security/file-integrity-check.md#seal) and the list of enabled
plugins that is read at boot before the database is reachable
(`storage/framework/cache/enabled_plugins.json`). A cache that does not verify is treated as
missing: no plugin providers register for that request, the mismatch is logged, and the
cache is rebuilt from the database. The plugin scanner reports any extension code that
refers to the key (`dangerous_api.integrity_key`).

It also signs every backup archive, so a restore can refuse an archive that was put in
place of the one recorded ([Signed Backups](backup-commands.md#signed-backups)).

It is kept in `.env` because that is outside the database, which is what the chain
guards, and outside the backup archive. Restoring a backup on another server therefore
needs the key copied over by hand; without it the restored rows and seals fail with
`key_unavailable`.

### Creating the key

The installer creates it for a new site. An existing site keeps working as before
until its operator runs:

```bash
php artisan dls:integrity:key          # writes INTEGRITY_KEY=2:... to .env
php artisan dls:integrity:key --show   # prints the line instead, for a read-only .env
```

Nothing writes `.env` during an update. Until the key exists, Site Health recommends
creating it, the chain stays unkeyed and the seals keep the old key.

Creating the first key also seals the existing file-integrity baseline as it stands,
without regenerating it.

### Rotating the key

```bash
php artisan dls:integrity:key --rotate
```

This writes a new key with the next version and moves the old one to
`INTEGRITY_PREVIOUS_KEYS`. Rows and seals written from then on use the new key; those
written before still verify with the old one. Keep an old key for as long as anything it
signed is kept: removing it makes those rows and seals fail with `key_unavailable`.

Creating and rotating the key are recorded in the audit log
(`integrity_key_created`, `integrity_key_rotated`). After either:

- run `php artisan config:cache` when the configuration is cached
- restart long-running processes (queue workers, the scheduler) so they read the new
  key. Until they do, they keep signing with the old one, which still verifies.

### Versions

| Version | Rows | Seals |
|---------|------|-------|
| 0 | Plain SHA-256, written before keying | — |
| 1 | — | `AUDIT_LOG_SECRET`, or `APP_KEY` when unset (every seal made before keying) |
| 2 and up | HMAC-SHA256 with that version's key | HMAC-SHA256 with that version's key |

Version 1 seals keep verifying only while `AUDIT_LOG_SECRET` (or, when it is unset,
`APP_KEY`) stays as it is.

### Where keying starts

A row of version 0 verifies with no key at all, so accepting one anywhere would let a
rewrite turn keyed rows back into unkeyed ones. The first row each key version hashes is
therefore recorded in `audit_log_key_epochs`, signed with that version's key. From the
earliest valid epoch on:

- an unkeyed row fails with `unkeyed_after_keying`
- a keyed row needs a valid epoch at or before it, or fails with `key_epoch_missing`
- an epoch whose signature does not verify fails the verification as a whole

Deleting the epochs together with rewriting every keyed row back to unkeyed is not
caught by the chain alone. The keyed daily seals still pin each completed day's last
row, so that rewrite is limited to the rows not sealed yet.

## How It Works

### Hash Chain

```
[Log 1] ──hash──> [Log 2] ──hash──> [Log 3] ──hash──> ...
   │                 │                 │
   └─ genesis        └─ hash(Log 1)    └─ hash(Log 2)
```

The following fields are added to each log record:

| Field | Description |
|-------|-------------|
| `record_hash` | SHA-256 hash of this record (64 characters) |
| `previous_hash` | Hash of the previous record ('genesis' for the first) |
| `chain_sequence` | Sequential number within the chain |
| `hash_algorithm` | Algorithm used (`hmac-sha256`, or `sha256` for an unkeyed row) |
| `hash_key_version` | Integrity key version that hashed the row (0 = unkeyed) |
| `verification_status` | Verification result (valid/invalid/null) |
| `last_verified_at` | Last verification timestamp |

### Hash Calculation Target

```php
$data = implode('|', [
    $this->id,
    $this->occurred_at->toIso8601String(),
    $this->severity,
    $this->outcome,
    $this->category,
    $this->action,
    $this->actor_type,
    $this->actor_id,
    $this->target_type,
    $this->target_id,
    $this->ip_address,
    json_encode($this->context),
    $previousHash,  // Hash of the previous record
]);

// Keyed row (hash_key_version 2 and up)
$hash = hash_hmac('sha256', $data, $chainKey);

// Row written before keying (hash_key_version 0)
$hash = hash('sha256', $data);
```

The key version itself is not part of `$data`: changing it only selects a key the hash
does not match.

## Daily Seal

Each completed day is pinned by a daily seal. Deleting or inserting a row, or rewriting the end of a day, is detected because the day no longer matches its seal.

### Daily Seal Table

| Field | Description |
|-------|-------------|
| `seal_date` | Target date |
| `first_log_id` | First log ID of the day |
| `last_log_id` | Last log ID of the day |
| `log_count` | Number of log entries |
| `final_hash` | Hash of the final log entry |
| `daily_signature` | The seal's HMAC-SHA256 |
| `key_version` | Seal key version (see "Versions") |

## Retention (Deleting Old Rows)

Old audit rows are deleted through one path, whichever screen or command starts it: the cleanup on the audit log screen, the **Audit Logs** entry on the database screen, and `php artisan dls:database:cleanup --type=audit_logs --days=N`. All three are super-administrator or operator actions, and all three do the same thing:

1. **Record the run first.** An `audit_log.cleanup` row (actor, number of days, cutoff, expected count, and where it came from) is written before anything is deleted, so the deletion is part of the chain it shortens. If that row cannot be written, nothing is deleted.
2. **Delete whole days from the start of the chain.** The cutoff is moved back to the start of a day, and rows are removed from the start of the chain by id, so what is left has no holes. At least one day is always kept; asking for `0` days is refused.
3. **Retire the seals of the deleted rows.** A daily seal that covered a deleted row is removed with it, so seal verification no longer reports those days.
4. **Record a retention point.** The first chained row left, and the `previous_hash` it carries, are stored in `audit_log_retention_points`, signed with the integrity key (or with `AUDIT_LOG_SECRET` / `APP_KEY` on a site without one). Full-chain verification accepts that row in place of the genesis row only when it matches the latest point whose signature verifies.

Rows deleted any other way — directly in the database, or past the latest retention point — are still reported: the first row then matches no valid point (`invalid_genesis`), and the seals of the affected days fail.

**A site that deleted rows before this existed** reports `invalid_genesis` and failed seals for those days. Run a retention once (any number of days that keeps the rows you want): even when it has nothing left to delete, it adopts the current first row as a retention point and removes the seals of rows that are gone. That run is in the audit log like any other. Then run `dls:audit:integrity verify --all` so the rows marked as tampered are verified again.

## Commands

### Building the Hash Chain

```bash
# Set up hash chain for unprocessed logs
php artisan dls:audit:integrity build

# Limit the number of records to process
php artisan dls:audit:integrity build --limit=500
```

### Verifying Integrity

```bash
# Standard pass: every daily seal + the chain since the last verified record
php artisan dls:audit:integrity verify

# Full pass: every daily seal + every chained record
php artisan dls:audit:integrity verify --all

# Verify a specific ID range only
php artisan dls:audit:integrity verify --from=1000 --to=2000

# Verify the daily seal for a specific date (including the chain inside that day)
php artisan dls:audit:integrity verify --date=2025-12-20
```

What the standard pass covers:

- **Every daily seal, O(1) per day.** The seal's HMAC is recomputed and the row
  count and final hash are compared. This catches deleted or inserted rows, a
  rewritten tail and a tampered seal row, for every retained day.
- **The chain from the last verified record onward, O(rows).** Records that were
  already marked `valid` are not re-hashed; the newest of them is used as the anchor.

What it does **not** cover: an in-place edit of an already verified row that leaves
`record_hash` untouched. Only re-hashing that row detects it, so run
`verify --all` on a documented cadence (weekly is a reasonable default). The
command prints a reminder after every incremental pass.

The command exits non-zero when any seal or record fails, or when records are
still marked as tampered from an earlier run.

### Creating Daily Seals

```bash
# Create daily seals for the past 7 days
php artisan dls:audit:integrity seal

# Specify the number of days
php artisan dls:audit:integrity seal --days=30

# Create a seal for a specific date
php artisan dls:audit:integrity seal --date=2025-12-20
```

### Displaying Statistics

```bash
php artisan dls:audit:integrity stats
```

Example output:
```
Audit Log Integrity Statistics

+---------------------------+--------+
| Item                      | Value  |
+---------------------------+--------+
| Total logs                | 15420  |
| Hash chain set            | 15420  |
| Hash chain not set        | 0      |
| Verified                  | 15420  |
| Tampering detected        | 0      |
| Not verified              | 0      |
+---------------------------+--------+

Daily Seal Statistics (past 30 days)

+------------------+-------+
| Item             | Value |
+------------------+-------+
| Total seals      | 30    |
| Valid seals      | 30    |
| Invalid seals    | 0     |
| Sealed log count | 15420 |
+------------------+-------+
```

## Programmatic Usage

### Logging with Hash Chain

```php
use App\Models\AuditLog;

// Standard logging (without hash chain)
AuditLog::log([
    'category' => AuditLog::CATEGORY_AUTH,
    'action' => AuditLog::ACTION_LOGIN,
    'actor' => $member,
]);

// Log with hash chain
AuditLog::logWithHashChain([
    'category' => AuditLog::CATEGORY_SECURITY,
    'action' => AuditLog::ACTION_SETTINGS_UPDATED,
    'actor' => $member,
    'context' => ['changes' => $changes],
]);
```

### Integrity Verification Service

```php
use App\Services\AuditLogIntegrityService;

$service = app(AuditLogIntegrityService::class);

// Verify the chain
$result = $service->verifyChain();
if (!$result['is_valid']) {
    // Tampering detected
    foreach ($result['errors'] as $error) {
        Log::alert('Audit log tampered', $error);
    }
}

// Create a daily seal
$seal = $service->createDailySeal(now()->subDay());

// Verify a daily seal
$result = $service->verifyDailySeal(now()->subDay());

// Get statistics
$stats = $service->getStats();
```

### Handling Tampering Detection

```php
// Retrieve tampered logs
$tamperedLogs = AuditLog::tampered()->get();

foreach ($tamperedLogs as $log) {
    // Send alert
    app(SystemNotificationService::class)->sendAdminNotification(
        'Audit Log Tampering Detected',
        "Log ID {$log->id} has been tampered with.",
        ['audit_log_id' => $log->id]
    );
}
```

## Admin Panel

### Site Health

The dashboard's **Site Health** panel (advanced mode) shows an **Audit Log Integrity**
item derived from `AuditLogIntegrityService::getHealth()`:

| State | Badge | Meaning |
|-------|-------|---------|
| Tampered | Critical | A record or a daily seal failed verification |
| Chain stalled | Warning | Entries have waited more than 2 hours to be chained — linking on write failed for them and the hourly `dls:audit:integrity build` is not running |
| Seal overdue | Warning | The most recent completed day with entries has no seal after 04:30 the next day — the daily `dls:audit:integrity seal` is not running |
| Not keyed | Recommended | No integrity key is configured, so the chain is unkeyed (shown only when nothing worse applies). Run `php artisan dls:integrity:key` |
| Verification stale | Recommended | An entry chained more than 30 days ago has never been verified, or the oldest verification is older than 30 days (an incremental pass does not refresh old rows — run `verify --all`). Entries chained since the last pass are expected to be unverified and do not count |
| OK | OK | Chain and seals are up to date (day one shows OK: seals only exist for completed days) |

This is the safety net for a missing cron: without it a scheduler that never
runs leaves the chain silently empty. The snapshot is cached for five minutes;
every `dls:audit:integrity` run clears the cache.

### Audit Log Detail

The audit log detail screen shows each entry's chain sequence, record hash,
verification status (verified / tampered / not verified yet / not chained yet)
and last verification time. These fields are read-only; the command above
maintains them.

## Recommended Operations

### Scheduled Tasks (Scheduler)

Core schedules chain building, sealing and verification in `routes/console.php` —
nothing to configure beyond running the Laravel scheduler (`php artisan schedule:run`
from cron):

| Task | Schedule |
|------|----------|
| `dls:audit:integrity build` | hourly (links rows that could not be linked on write) |
| `dls:audit:integrity seal` | daily at 03:30 (after the 03:00 file-integrity scan) |
| `dls:audit:integrity verify` | daily at 03:45 (after the seal) |

Rows are linked as they are written. The chain is also built once when the web
installer completes, which links anything written before the lock table existed.

Generation is always on and has no switch: a record cannot be protected
retroactively, so protection must not depend on someone remembering to run it.
Verification runs daily (an incremental `dls:audit:integrity verify`, which meets the
daily review PCI DSS 10.4.1 expects; NIST AU-9 sets no cadence). When it fails, every
administrator who can open **Security → Integrity** sees a banner across the admin
panel, and the admin notification mail is sent when notifications and a mail server are
configured. The mail goes out once, when the failure is first found; the banner stays
until a later verification passes. A manual `verify` or `verify --all` (but not a
`--date` or `--from`/`--to` run, which covers only a slice) raises or clears the banner
the same way. The scheduled run is incremental, so still run `verify --all`
periodically (see "Verifying Integrity").

### Security Considerations

1. **Protect the integrity key**: The chain and the seals detect tampering **in the database**. An attacker who can also read `.env` can recompute both, and so can code running inside the application. Rotate the key when you suspect it has leaked (see "Rotating the key"), and keep the previous keys for as long as what they signed is kept. Seals made before keying stay on `AUDIT_LOG_SECRET` (or `APP_KEY`); do not change it while they are kept
2. **Regular verification**: Run `dls:audit:integrity verify` on a documented cadence and `verify --all` periodically (see "Verifying Integrity")
3. **Alert configuration**: Configure the notification e-mail and the mail server so that a failed daily verification is mailed as well as shown as a banner
4. **Backups**: Include the daily seal table in your backups
5. **Access control**: Restrict direct access to the audit log table

## Technical Specifications

### Hash Algorithms

- **Record hash**: HMAC-SHA256 with the chain key (SHA-256 for a row written before keying)
- **Daily seal**: HMAC-SHA256
- **Key derivation**: HKDF-SHA256 from `INTEGRITY_KEY`, one key per use

### Verification Error Codes

| Code | Description |
|------|-------------|
| `hash_mismatch` | Record hash does not match |
| `chain_broken` | Link to the previous record is broken |
| `sequence_gap` | Gap in the sequence numbers |
| `invalid_genesis` | The first record is neither the genesis record nor the one the latest valid retention point records (see "Retention") |
| `redaction_unrecorded` | The record is marked redacted, but no recorded erasure explains it |
| `key_unavailable` | The record's key version is not configured (its key was removed from `.env`) |
| `unkeyed_after_keying` | An unkeyed record after the point where keying started |
| `key_epoch_missing` | A keyed record with no valid key epoch at or before it |

### Redacted Records (Personal-Data Erasure)

Erasing a member's personal data (Privacy → erase) keeps their audit rows
but clears `ip_address` and replaces the other identifying fields. Because
`ip_address` is part of the record hash, a redacted row no longer matches
its own hash, and the hash cannot be recomputed without the value that was
erased.

So the erasure records itself. It writes one `privacy_data_erased` row
naming the operator and the subject (by id only), and stamps every row it
redacts with `redacted_at` and `redaction_id`, which equals that row's
`request_id`. The erasure is refused, and nothing is erased, if its row
cannot be written.

Verification then treats a redacted row as follows:

- The row's own hash is not checked. Its place in the chain still is: the
  next row's `previous_hash` and the daily seal pin its `record_hash`, so the
  row cannot be removed or reordered unnoticed.
- The erasure row must exist, carry the row's `redaction_id`, name the row's
  actor as its subject and come after the row. Otherwise the row fails with
  `redaction_unrecorded`.
- An accepted row is counted as **redacted** (verification status
  `redacted`), not as valid or tampered, and does not raise the tampering
  alert.

Fields outside the hash (`user_agent`, `actor_name`, `target_label`) were
never protected by it; see "Hash Calculation Target" above.

Rows redacted before this behaviour existed carry no `redacted_at` and still
fail with `hash_mismatch`. They are not backfilled: nothing records which
erasure changed them.

### Performance

- Hash calculation: ~0.1ms per record
- Chain verification: ~1,000 records/second
- Daily seal creation: ~0.5 seconds per day

## Planned for Post-Beta

- ON/OFF and frequency settings for the scheduled verification (verification only — generation stays always-on)
- "Verify now" button in the admin panel (queued; a synchronous chain pass grows with the row count)
- Real-time tampering detection
- External timestamping service integration
- Log export/import with signatures
