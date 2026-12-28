# 署名の鍵、ルート鍵、失効

英語版は [docs/development/security/signing-keys.md](../../../development/security/signing-keys.md) を参照してください。

拡張（とコア自身のマニフェスト）に署名した鍵をどう扱うかは、コアの 1 か所
`App\Services\Plugin\SigningKeyTrust` で、次の順番で決まります。

1. **失効** — 有効な署名済みの失効の一覧に載っている鍵です。鍵がほかにどうであっても、署名は無効と
   報告します。
2. **固定** — `config/core-integrity.php` の `pinned_public_keys` にある鍵です。固定した値だけで検証し、
   段階と名前はその項目から取ります。
3. **証明** — 鍵を配るサービスが鍵と一緒に証明書を返し、その証明書が `pinned_root_keys` の鍵によって、
   この `key_id` と公開鍵に対して署名されていて、そのルート鍵が与えてよい段階を名乗っている場合です。
   段階と名前は証明書から取ります。
4. **取得** — サービスが返すそれ以外の鍵です。署名は検証できますが、段階も名前も表示せず、キャッシュした
   鍵を別の鍵に置き換えることはしません（最初に見た鍵を信じる）。

そのため、毎年の新しい署名の鍵は、固定したルート鍵が証明すれば**コアのリリースが要りません**。外す
必要のある鍵は、固定した鍵も含めて、新しい失効の一覧を公開すれば外れます。**ルート鍵**を外すときだけは、
コアのリリースが要ります。

## 固定するルート鍵

```php
'pinned_root_keys' => [
    'dixlase-root-a' => [
        'key' => 'base64:...',
        'tiers' => ['official'],
    ],
],
```

`tiers` は、そのルート鍵の証明書が与えてよい段階です。`local` は決して与えられません。

## ルート鍵が署名するもの

どちらも JSON です。`signature` の欄は、ほかのすべての欄に対する Ed25519 の分離署名で、
`App\Support\Signing\CanonicalJson` の形にしたものに署名します。どの深さでもオブジェクトのキーを
並べ替え、リストは順番のまま、`JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE` で書き出します。
署名する側は、まったく同じバイト列を作る必要があります。

### 鍵の証明書

`GET /api/v1/authority/keys/{keyId}` の `certificate` の欄で返します。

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

証明書は鍵と一緒に `authority_public_keys.certificate` にキャッシュし、使うたびに確かめ直します。
`not_after` は目安です。過ぎた鍵はログに残しますが、拒みません。署名には信頼できる時刻がなく、拒むと
その日より前に署名した拡張がすべて止まってしまうためです。

### 失効の一覧

`GET /api/v1/authority/revocations` で配ります。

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

`php artisan dls:signing:revocations` が取りに行きます（毎日 04:10 に定期実行）。一覧を保存するのは、
固定したルート鍵が署名していて、番号が有効な一覧より小さくないときだけです。古い一覧を出し直して失効を
取り消すことはできません。サービスに届かないサイトは、最後に受け付けた一覧を使い続けます。保存した一覧は、
読むたびに確かめ直します。

## 互換

すべて足すだけの変更です。マニフェストも既存の署名も変わらず、これより前のコアは `certificate` の欄を
無視します。そうしたコアにとって、証明された鍵は取得した鍵と同じです。翌年の鍵も直接固定しておけば、
このリリースを飛ばしたサイトも困りません。
