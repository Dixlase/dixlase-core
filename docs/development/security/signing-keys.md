# Signing keys, root keys and revocation

For Japanese, see [docs/ja/development/security/signing-keys.md](../../ja/development/security/signing-keys.md).

Core decides what it believes about the key that signed an extension (or core's own manifest) in one
place, `App\Services\Plugin\SigningKeyTrust`, in this order:

1. **Revoked** — the key is on the signed revocation list in force. The signature is reported as
   invalid, whatever else is true about the key.
2. **Pinned** — the key is in `config/core-integrity.php` `pinned_public_keys`. It is verified with
   the pinned value only, and the tier and name come from that entry.
3. **Certified** — the key-publishing service returns, next to the key, a certificate that a key in
   `pinned_root_keys` signed for exactly this `key_id` and public key, naming a tier that root may
   grant. The tier and name come from the certificate.
4. **Fetched** — anything else the service returns. The signature can verify, but no tier and no name
   are shown, and a cached key is never replaced by a different one (trust on first use).

So a new yearly signing key needs **no core release** once a pinned root has certified it, and a key
that has to be withdrawn — pinned keys included — is withdrawn by publishing a new revocation list.
Withdrawing a **root** key still takes a core release.

## Pinned root keys

```php
'pinned_root_keys' => [
    'dixlase-root-a' => [
        'key' => 'base64:...',
        'tiers' => ['official'],
    ],
],
```

`tiers` limits what that root's certificates may grant. `local` can never be granted.

## Documents a root key signs

Both are JSON. The `signature` field is a detached Ed25519 signature over every other field, encoded
by `App\Support\Signing\CanonicalJson`: object keys sorted at every depth, lists in their order,
`JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE`. A signer has to produce exactly those bytes.

### Key certificate

Returned as the `certificate` field of `GET /api/v1/authority/keys/{keyId}`.

```json
{
  "type": "dixlase-key-certificate",
  "version": 1,
  "key_id": "dixlase-authority-2028",
  "public_key": "base64:...",
  "algorithm": "ed25519",
  "tier": "official",
  "label": "Dixlase Authority",
  "issued_at": "2027-12-20",
  "not_after": "2028-12-31",
  "root_key_id": "dixlase-root-a",
  "signature": "base64:..."
}
```

The certificate is cached with the key in `authority_public_keys.certificate` and verified again on
every use. `not_after` is advisory: a key past it is logged, never refused, because a signature
carries no trusted time and refusing it would break every extension signed before that date.

### Revocation list

Served at `GET /api/v1/authority/revocations`.

```json
{
  "type": "dixlase-key-revocations",
  "version": 1,
  "serial": 2,
  "issued_at": "2027-03-01",
  "revoked": [
    {"key_id": "dixlase-authority-2027", "revoked_at": "2027-03-01", "reason": "key compromise"}
  ],
  "root_key_id": "dixlase-root-a",
  "signature": "base64:..."
}
```

`php artisan dls:signing:revocations` fetches it (scheduled daily at 04:10). A list is stored only
when a pinned root signed it and its serial is not lower than the one in force, so an older list
cannot be replayed to take a revocation back. A site that cannot reach the service keeps the last list
it accepted. Stored lists are verified again whenever they are read.

## Compatibility

All of this is additive. Manifests and existing signatures are unchanged, and a core that predates it
simply ignores the `certificate` field: to such a core a certified key is a fetched key. Pinning the
next yearly key directly as well covers sites that skip the release.
