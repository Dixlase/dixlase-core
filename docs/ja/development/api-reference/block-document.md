# ブロックの文書

> **実験的な仕様です。** ブロックの契約は、リリースしたエディターで使われるまで Plugin API の
> 凍結の対象に入りません。それまでは、どのリリースでも変わることがあります。

## 概要

ブロックの文書は、GUI エディターの内容を保存する JSON です。どのエディターでも読み書きでき、
ブロックを出していた拡張機能を外しても読めます。

コアはまだこの文書を保存も描画もしません。このページでは、形式と、それを読み、検証し、
説明するクラスについて書きます。

```json
{
  "version": 1,
  "blocks": [
    {
      "id": "b_7k2m9x",
      "type": "core.heading",
      "version": 1,
      "attrs": { "level": 2, "text": [{ "text": "私たちの仕事" }] },
      "style": { "color": "primary", "spacing": { "top": "lg", "bottom": "24px" } },
      "children": []
    }
  ]
}
```

## 1. 外側の形

| キー | 意味 | 省いたとき |
| --- | --- | --- |
| `version`（文書） | 外側の形の版。`1` | 受け付けない |
| `blocks` | ブロックを順に並べたもの | 受け付けない |
| `id` | 文書の中で重複しない ID。ブロックを動かしても変わらない。HTML の id に使える | 新しい ID を付ける |
| `type` | `<プラグインのスラッグ>.<ブロック名>`、または `core.<ブロック名>` | 受け付けない |
| `version`（ブロック） | `attrs` を書いたブロックの種類の版 | `1` |
| `attrs` | 内容 | `{}` |
| `style` | 見た目 | `{}` |
| `children` | 中に入っているブロック | `[]` |

- 形の正しくない ID と、前のブロックがすでに使っている ID も付け直します。
- 空の `attrs` と `style` は `{}` で書きます。PHP は空の配列を `[]` と書くので、`[]` も空の
  オブジェクトとして読みます。
- ほかのキーは残し、そのまま書き戻します。
- ブロックの入れ子は 10 階層までです。

## 2. 値

### 文章

文章は、文字列を順に並べたものです。改行は `\n` です。HTML は入りません。

```json
[
  { "text": "まず" },
  { "text": "ガイド", "marks": [{ "type": "bold" }, { "type": "link", "href": "/guide" }] },
  { "text": "を読みます。\nそれから始めます。" }
]
```

装飾は `bold`、`italic`、`link` で、1 つの文字列にそれぞれ 1 回までです。

### リストの項目

`{ "text": [文字列の並び], "list": { "ordered": false, "items": [...] } }` です。`list` と
`ordered` は省けます。項目はブロックではないので、ID もスタイルも持ちません。

### URL

空（まだ決めていない）か、`http://`、`https://`、`mailto:`、`tel:`、`/`、`#`、`?` のどれかで
始まるもので、空白と制御文字を含みません。リンクの `href` は空にできません。

### スタイル

| 項目 | 値 |
| --- | --- |
| `align` | `start`、`center`、`end` |
| `color` | `default`、`muted`、`primary`、`inverse` |
| `background` | `none`、`subtle`、`primary` |
| `spacing` | `top` と `bottom`。それぞれ `none`、`sm`、`md`、`lg` か、`px`・`rem`・`em`・`%` の長さ |

名前に決まった見た目はなく、ブロックを描画する側が決めます。自由な CSS は形式に含みません。

## 3. コアのブロックの種類

| 種類 | `attrs` | `style` |
| --- | --- | --- |
| `core.paragraph` | `text` | すべて |
| `core.heading` | `text`、`level`（1〜6、既定は 2） | すべて |
| `core.list` | `items`、`ordered` | `color`、`background`、`spacing` |
| `core.image` | `src`、`alt`、`caption` | `align`、`spacing` |
| `core.quote` | `text`、`cite` | すべて |
| `core.embed` | `url` | `align`、`spacing` |
| `core.html` | `html` | `spacing` |
| `core.button` | `label`、`url`、`variant`（`primary`、`secondary`） | `align`、`spacing` |
| `core.columns` | なし。`core.column` を 1〜4 個持つ | `background`、`spacing` |
| `core.column` | なし。カラム以外のブロックを持てる | `background` |

記事の一覧のようにコンテンツを並べるブロックは、そのコンテンツを持つ拡張機能が出します。

## 4. 読む、検証する、書く

```php
use App\DTO\Blocks\BlockDocument;
use App\Services\Blocks\BlockDocumentNormalizer;
use App\Services\Blocks\BlockDocumentValidator;
use App\Services\Blocks\CoreBlockTypes;

$types = CoreBlockTypes::all();
$document = BlockDocument::fromJson($json);          // 外側の形が壊れていれば InvalidBlockDocumentException
$issues = app(BlockDocumentValidator::class)->validate($document, $types);
$json = app(BlockDocumentNormalizer::class)->normalize($document, $types)->toJson();
```

問題には 2 種類あります。

- **外側の形が壊れている。** 扱える文書がないので、読むときに例外を投げます。
- **使えないブロックがある。** 種類が分からないか、値が許されていません。1 件ごとに、`code`、
  ブロックの ID、問題の場所（`path`）を持つ `BlockIssue` を返します。ブロックは元のまま文書に
  残るので、拡張機能を戻したときに何も失われません。

保存するときだけでなく、読むときにも検証してください。取り込みや直接の編集で入ることもある
ためです。**問題のあるブロックは描画しないでください。** `javascript:` のリンクがページに出る
のを防いでいるのは、この検証です。

正規化（`BlockDocumentNormalizer`）は、同じ文章を同じ形にそろえます。同じ装飾が隣り合う
文字列をまとめ、空のものを消し、装飾の順番をそろえます。

## 5. ブロックの種類を書く

種類は `BlockDescriptor` で書きます。`configSchema` には、属性ごとの JSON Schema を名前で
引けるように入れます。

```php
new BlockDescriptor(
    key: 'example.map',
    label: 'example::blocks.map',
    configSchema: [
        'zoom' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 20],
        'note' => ['$ref' => '#/$defs/text'],
    ],
    defaultConfig: ['zoom' => 10, 'note' => []],
    styles: ['spacing'],
);
```

- `$ref` で指せるのは `#/$defs/text`、`#/$defs/listItems`、`#/$defs/url` です。
- 使えるキーワード：`$ref`、`type`、`enum`、`const`、`anyOf`、`pattern`、`minLength`、
  `maxLength`、`minimum`、`maximum`、`items`、`minItems`、`maxItems`、`uniqueItems`、
  `contains`、`minContains`、`maxContains`、`properties`、`required`、
  `additionalProperties`。`title`、`description`、`default`、`examples`、`format` も書けますが、
  値は制限しません。ほかのキーワードは例外になります。規則が黙って無視されるのを防ぐためです。
- `maxChildren` を指定しないブロックは、ほかのブロックを持てません（`null` なら数の制限なし）。
  `allowedChildren`、`allowedParents`、`disallowedAncestors` で置ける場所を絞れます。

## 6. JSON Schema

`BlockDocumentSchema::build($types)` は、形式を JSON Schema（draft 2020-12）で返します。文書を
送る前に確かめたい外部のツールや AI エージェントのためのものです。PHP も同じ定義で検証します。
違いは 3 つあります。

- ID が重複しないことは、スキーマでは表せません。
- `disallowedAncestors` は、直接の親にだけ当てはめます。
- 知らない拡張機能のブロックは受け入れます（PHP では `BlockIssue` になります）。知らない `core.` の
  種類は、どちらも受け付けません。
