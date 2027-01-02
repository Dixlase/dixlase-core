# リソースの形

## 概要

`App\DTO\Api\ApiResourceDTO`（`@api`）は、`ApiResourceProviderInterface` を実装した拡張機能が
コンテンツをコアに渡すための形です。このページでは各プロパティの意味を説明します。どの
プロバイダーも同じように埋め、ヘッドレスのフロントは 1 つの形だけを知ればよいようにします。

リソースのデータは 3 か所に入り、それぞれ役割が 1 つです。

| 場所 | 入れるもの |
| --- | --- |
| 名前のあるプロパティ | ページかどうかに関わらず、どのリソースも持つもの |
| `fields` | リソースの型のある値。フィールドのキーで引く |
| `meta` | コンテンツではない、プロバイダー独自のおまけ |

## 1. プロパティ

| PHP | JSON | 型 | 意味 |
| --- | --- | --- | --- |
| `id` | `id` | string | リソースの ID |
| `type` | `type` | string | リソースの種類（`page`、`post`、`event`） |
| `slug` | `slug` | string | スラッグ |
| `title` | `title` | string\|null | タイトル |
| `content` | `content` | string\|null | 本文。形式は `content_format` が示す |
| `contentFormat` | `content_format` | string\|null | `html`、`markdown`、`blocks` のどれか。指定しないときは null |
| `excerpt` | `excerpt` | string\|null | 抜粋 |
| `metaDescription` | `meta_description` | string\|null | メタディスクリプション |
| `status` | `status` | string | `published`、`draft`、`scheduled` |
| `publishedAt` | `published_at` | string\|null | ISO 8601 |
| `updatedAt` | `updated_at` | string\|null | ISO 8601 |
| `url` | `url` | string\|null | フロントの URL |
| `source` | `source` | string | 提供する拡張機能のスラッグ |
| `fields` | `fields` | object | 型のある値。フィールドのキーで引く。ないときは `{}` |
| `meta` | `meta` | object\|array | プロバイダーのおまけ |

`contentFormat` と `fields` はコンストラクタの最後にあり、省略できます。そのため、この 2 つが
入る前に書いた呼び出しもそのまま動きます。3 つ以外の形式は `InvalidArgumentException` で
拒否します。`ApiResourceDTO::CONTENT_FORMAT_*` の定数を使ってください。

## 2. `content_format`

| 値 | `content` の中身 | 受け取る側は |
| --- | --- | --- |
| `html` | 描画済みの HTML | そのまま出す |
| `markdown` | Markdown のソース | 描画する |
| `blocks` | JSON の[ブロックの文書](block-document.md) | ブロックごとに描画する |
| null | 指定なし（これまでのリソースはすべてこれ） | プロバイダーの説明を見る。推測しない |

## 3. `fields`

値は JSON のスカラー、リスト、オブジェクトで、フィールドのキーで並べます。それぞれの値の形は
プロバイダーが決めます。

```php
return new ApiResourceDTO(/* ... */, contentFormat: ApiResourceDTO::CONTENT_FORMAT_HTML, fields: $fields);
```

2 種類の参照は形が決まっています。フロントはフィールドを知らなくても見分けられます。

| 参照先 | オブジェクト | 例 |
| --- | --- | --- |
| メディア | 少なくとも `id` と `url` | `{"id": 12, "url": "https://example.com/media/hero.jpg"}` |
| 別のリソース | 少なくとも `type` と `id` | `{"type": "place", "id": "7"}` |

参照はキーを足してもかまいません（`alt`、`width`、`slug`、`url`）。減らしてはいけません。

```json
{
  "type": "event",
  "content": "<p>Doors open at six.</p>",
  "content_format": "html",
  "fields": {
    "starts_on": "2026-12-01",
    "hero": {"id": 12, "url": "https://example.com/media/hero.jpg"},
    "venue": {"type": "place", "id": "7"}
  },
  "meta": {"views": 3}
}
```

## 4. `meta`

`meta` には、プロバイダーが渡したいもののうちコンテンツではないもの（カウンター、
キャッシュのヒント、プロバイダー独自の ID）を入れます。コンテンツは入れないでください。
フロントが表示する値は `fields` に入れます。そうすれば、その形は 1 つのプロバイダーの
癖ではなく、フィールドの種類が決めます。

## 5. 1 つのクラスから複数のリソースの種類を出す

プロバイダーは、`getResourceType()` が返す 1 つのリソースの種類を表します。拡張機能の
リソースの種類が実行時に決まる（管理者が作るレコードごとに 1 つ）ときは、1 つのクラスで
すべてを出せます。リソースの種類ごとにインスタンスを作り、それぞれ別の名前で登録して、
どれにも `plugin.capabilities` のタグを付けます。

```php
foreach ($types as $type) {
    $this->app->singleton("my-extension.api.{$type->key}", fn () => new EntryProvider($type));
    $this->app->tag(["my-extension.api.{$type->key}"], PluginServiceResolver::CAPABILITY_TAG);
}
```

リソースの種類が違うので、`PluginServiceResolver` はどれも残します。プラグイン、クラス、
リソースの種類がすべて同じインスタンスは 1 つのプロバイダーとみなし、最初の 1 つだけを
残します。

## 6. `/api/v1/resources` で出す

コアは、すべてのプロバイダーを 3 つのルートで出します。どれも `read:content` のスコープを持つ
API キーが必要です。`plugin.api` のグループに入るので、「APIを有効にする」がオフのあいだは
`503 api_disabled` を返します。

| ルート | 返すもの |
| --- | --- |
| `GET /api/v1/resources` | リソースの種類ごとに `type`、`label`、`source`（プラグインのスラッグ）、`filters`（キー → 説明）、`conflict` |
| `GET /api/v1/resources/{type}` | `listResources()`。`meta.pagination` と `links.next` / `links.prev` のある一覧 |
| `GET /api/v1/resources/{type}/{slug}` | `findBySlug()`。1 件のリソース |

- **出すのは、今のサイトで有効なプラグインだけです。** インストールされていても、そのサイトで
  有効でないプラグインのプロバイダーは、3 つのルートのどれにも出ません。
- **出すのは、公開済みのコンテンツだけです。** `status` が `published` でないリソースは、1 件の
  ルートでは 404 になり、一覧からは落とされます。落とすのはプロバイダーがページに分けたあと
  なので、下書きを返すプロバイダーはページの件数を間違えて伝えることになります。公開済みの
  コンテンツだけを返してください。
- **一覧は `page`（1 から）と `per_page`（1〜100、既定は 20）を受け付けます。** ほかに
  `getAvailableFilters()` の各キーをクエリパラメーターとして受け付け、文字列として
  `listResources()` に渡します。それ以外のクエリパラメーターは無視します。範囲外の値には
  `422 validation_failed` を返します。
- **知らない種類には `404 not_found` を返します。** 種類は `error.details.type` に入ります。
- **2 つのプロバイダーが名乗る種類は、どちらも出しません。** そのルートは
  `409 resource_type_conflict` を返し、`error.details.sources` にプラグインのスラッグが入ります。
  一覧ではその種類の `conflict` にスラッグが入り（`label` と `source` は null）、ログに警告が
  残ります。どちらを出すかを黙って決めることはしません。拡張機能の片方を無効にするか、片方に
  別の種類を使わせてください。

拡張機能は、自分の `/api/v1/{plugin-slug}/` の下で、さらに機能（プレビューのトークン、独自の
キャッシュの方針など）を足せます。

`ContentProviderCapableInterface` は非推奨です。上の一覧は、サイトのコンテンツの種類を、
あのインターフェースより多くの情報とともに出します。代わりに `ApiResourceProviderInterface` を
実装してください。
