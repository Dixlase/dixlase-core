# Block Document

> **Experimental.** The block contracts are outside the Plugin API freeze until a released
> editor has used them, and can change in any release before that.

## Overview

A block document is the JSON that GUI editor content is stored in. Any editor can read and
write it, and it stays readable when the extension that supplied a block is removed.

Core does not store or render these documents yet. This page describes the format, and the
classes that read, check and describe it.

```json
{
  "version": 1,
  "blocks": [
    {
      "id": "b_7k2m9x",
      "type": "core.heading",
      "version": 1,
      "attrs": { "level": 2, "text": [{ "text": "Our work" }] },
      "style": { "color": "primary", "spacing": { "top": "lg", "bottom": "24px" } },
      "children": []
    }
  ]
}
```

## 1. The envelope

| Key | Meaning | When left out |
| --- | --- | --- |
| `version` (document) | Version of the envelope, `1` | Refused |
| `blocks` | The blocks, in order | Refused |
| `id` | Unique in the document, and kept when the block moves. Usable as an HTML id | A new one is given |
| `type` | `<plugin-slug>.<block-name>`, or `core.<block-name>` | Refused |
| `version` (block) | Version of the block type that wrote `attrs` | `1` |
| `attrs` | Content | `{}` |
| `style` | Appearance | `{}` |
| `children` | The blocks inside this one | `[]` |

- An id that is malformed, or already taken by an earlier block, is replaced as well.
- An empty `attrs` or `style` is written as `{}`. `[]` is read as one, because that is what
  PHP writes for an empty array.
- Any other key is kept and written back.
- Blocks nest at most 10 levels deep.

## 2. Values

### Text

Text is a flat list of runs. A line break is `\n`. Text is never HTML.

```json
[
  { "text": "Read " },
  { "text": "the guide", "marks": [{ "type": "bold" }, { "type": "link", "href": "/guide" }] },
  { "text": ".\nThen start." }
]
```

The marks are `bold`, `italic` and `link`, each at most once per run.

### List items

`{ "text": [runs], "list": { "ordered": false, "items": [...] } }`, where `list` and
`ordered` are optional. An item is not a block, so it has no id or style.

### URLs

Empty (not set yet), or starting with `http://`, `https://`, `mailto:`, `tel:`, `/`, `#` or
`?`, with no spaces or control characters. A link's `href` cannot be empty.

### Style

| Property | Values |
| --- | --- |
| `align` | `start`, `center`, `end` |
| `color` | `default`, `muted`, `primary`, `inverse` |
| `background` | `none`, `subtle`, `primary` |
| `spacing` | `top` and `bottom`, each `none`, `sm`, `md`, `lg` or a length in `px`, `rem`, `em` or `%` |

The names have no fixed look; what draws the block gives them one. Free-form CSS is not part
of the format.

## 3. Core block types

| Type | `attrs` | `style` |
| --- | --- | --- |
| `core.paragraph` | `text` | all |
| `core.heading` | `text`, `level` (1–6, default 2) | all |
| `core.list` | `items`, `ordered` | `color`, `background`, `spacing` |
| `core.image` | `src`, `alt`, `caption` | `align`, `spacing` |
| `core.quote` | `text`, `cite` | all |
| `core.embed` | `url` | `align`, `spacing` |
| `core.html` | `html` | `spacing` |
| `core.button` | `label`, `url`, `variant` (`primary`, `secondary`) | `align`, `spacing` |
| `core.columns` | none; holds 1–4 `core.column` | `background`, `spacing` |
| `core.column` | none; holds any block except columns | `background` |

A block that lists content, such as posts, belongs to the extension that owns the content.

## 4. Reading, checking and writing

```php
use App\DTO\Blocks\BlockDocument;
use App\Services\Blocks\BlockDocumentNormalizer;
use App\Services\Blocks\BlockDocumentValidator;
use App\Services\Blocks\CoreBlockTypes;

$types = CoreBlockTypes::all();
$document = BlockDocument::fromJson($json);          // InvalidBlockDocumentException when the envelope is broken
$issues = app(BlockDocumentValidator::class)->validate($document, $types);
$json = app(BlockDocumentNormalizer::class)->normalize($document, $types)->toJson();
```

There are two kinds of problem:

- **The envelope is broken.** There is no document to work with, so reading throws.
- **A block cannot be used**: its type is unknown, or a value is not allowed. Each one is a
  `BlockIssue` with a `code`, the block's id and the `path` of the problem. The block stays in
  the document exactly as it was, so nothing is lost when its extension comes back.

Check a document when it is read as well as when it is saved; it can also arrive by import or
by a direct edit. **Never render a block that has an issue.** The check is what keeps a
`javascript:` link out of a page.

The normalizer gives equal text one form: neighbouring runs with the same marks are joined,
empty runs are dropped, and marks are put in one order.

## 5. Describing a block type

`BlockDescriptor` describes a type. `configSchema` holds a JSON Schema for each attribute,
keyed by name:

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

- `$ref` can point at `#/$defs/text`, `#/$defs/listItems` and `#/$defs/url`.
- Supported keywords: `$ref`, `type`, `enum`, `const`, `anyOf`, `pattern`, `minLength`,
  `maxLength`, `minimum`, `maximum`, `items`, `minItems`, `maxItems`, `uniqueItems`,
  `contains`, `minContains`, `maxContains`, `properties`, `required`, `additionalProperties`.
  `title`, `description`, `default`, `examples` and `format` are allowed but restrict
  nothing. Any other keyword throws, so that no rule is silently skipped.
- A block holds no other blocks unless `maxChildren` says so (`null` for any number).
  `allowedChildren`, `allowedParents` and `disallowedAncestors` restrict where blocks go.

## 6. JSON Schema

`BlockDocumentSchema::build($types)` returns the format as a JSON Schema (draft 2020-12), for
tools and AI agents that check a document before sending it. PHP checks by the same
definitions. Three things differ:

- The schema cannot say that ids are unique.
- It applies `disallowedAncestors` only to a block's direct parent.
- It accepts a block of an extension it does not know, which PHP reports as an issue. An
  unknown `core.` type is refused by both.
