# Resource Shape

## Overview

`App\DTO\Api\ApiResourceDTO` (`@api`) is how an extension implementing
`ApiResourceProviderInterface` hands a piece of content to core. This page describes what
each property means, so every provider fills it the same way and a headless front end has
one shape to learn.

A resource carries its data in three places, each with one job:

| Where | Holds |
| --- | --- |
| The named properties | What every resource has, page-like or not |
| `fields` | The resource's typed values, keyed by field key |
| `meta` | Provider-specific extras that are not part of the content |

## 1. Properties

| PHP | JSON | Type | Meaning |
| --- | --- | --- | --- |
| `id` | `id` | string | Resource ID |
| `type` | `type` | string | Resource type (`page`, `post`, `event`) |
| `slug` | `slug` | string | Slug |
| `title` | `title` | string\|null | Title |
| `content` | `content` | string\|null | Body, in the format `content_format` names |
| `contentFormat` | `content_format` | string\|null | `html`, `markdown` or `blocks`; null when unspecified |
| `excerpt` | `excerpt` | string\|null | Excerpt |
| `metaDescription` | `meta_description` | string\|null | Meta description |
| `status` | `status` | string | `published`, `draft` or `scheduled` |
| `publishedAt` | `published_at` | string\|null | ISO 8601 |
| `updatedAt` | `updated_at` | string\|null | ISO 8601 |
| `url` | `url` | string\|null | Front URL |
| `source` | `source` | string | Slug of the extension that provides it |
| `fields` | `fields` | object | Typed values, keyed by field key; `{}` when there are none |
| `meta` | `meta` | object\|array | Provider extras |

`contentFormat` and `fields` come last in the constructor and are optional, so a call
written before they existed keeps working. A format outside the three is refused with an
`InvalidArgumentException`; use the `ApiResourceDTO::CONTENT_FORMAT_*` constants.

## 2. `content_format`

| Value | `content` holds | A consumer should |
| --- | --- | --- |
| `html` | Rendered HTML | Print it |
| `markdown` | Markdown source | Render it |
| `blocks` | A [block document](block-document.md), as JSON | Render each block |
| null | Unspecified, as every resource was before | Read the provider's documentation; do not guess |

## 3. `fields`

Values are JSON scalars, lists or objects, keyed by field key. The provider decides each
value's shape:

```php
return new ApiResourceDTO(/* ... */, contentFormat: ApiResourceDTO::CONTENT_FORMAT_HTML, fields: $fields);
```

Two kinds of reference have a fixed shape, so a front end can recognise them without
knowing the field:

| Reference to | Object | Example |
| --- | --- | --- |
| A media item | at least `id` and `url` | `{"id": 12, "url": "https://example.com/media/hero.jpg"}` |
| Another resource | at least `type` and `id` | `{"type": "place", "id": "7"}` |

A reference may carry more keys (`alt`, `width`, `slug`, `url`), but never fewer.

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

`meta` is for what a provider wants to pass along that is not content: counters, cache
hints, its own identifiers. Do not put content there. A value a front end displays belongs
in `fields`, where its shape comes from a field type rather than from one provider's habit.

## 5. Several resource types from one class

A provider stands for one resource type, the one `getResourceType()` returns. When an
extension's resource types are defined at run time (one per record an administrator
creates), it may serve them all with one class: create one instance per resource type,
bind each under its own name and tag every one with `plugin.capabilities`.

```php
foreach ($types as $type) {
    $this->app->singleton("my-extension.api.{$type->key}", fn () => new EntryProvider($type));
    $this->app->tag(["my-extension.api.{$type->key}"], PluginServiceResolver::CAPABILITY_TAG);
}
```

`PluginServiceResolver` keeps each of them, because their resource types differ. Two
instances with the same plugin, class and resource type are one provider, and only the
first is kept.

## 6. Serving at `/api/v1/resources`

Core serves every provider at three routes. They need an API key with the `read:content`
scope, and they belong to the `plugin.api` group, so they answer `503 api_disabled` while
**Enable API** is off.

| Route | Returns |
| --- | --- |
| `GET /api/v1/resources` | Each resource type: `type`, `label`, `source` (the plugin slug), `filters` (key → description) and `conflict` |
| `GET /api/v1/resources/{type}` | `listResources()`, as a collection with `meta.pagination` and `links.next` / `links.prev` |
| `GET /api/v1/resources/{type}/{slug}` | `findBySlug()`, as a single resource |

- **Only plugins active on the current site are served.** A provider of a plugin that is
  installed but not active there is left out of all three routes.
- **Only published content is served.** A resource whose `status` is not `published` answers
  404 on the single route and is dropped from a list. Core drops it after the provider has
  paginated, so a provider that returns drafts reports a wrong page size: return published
  content only.
- **The list takes `page` (from 1) and `per_page` (1 to 100, default 20)**, and each key of
  `getAvailableFilters()` as a query parameter, passed to `listResources()` as a string.
  Other query parameters are ignored. An out-of-range value answers `422 validation_failed`.
- **An unknown type answers `404 not_found`**, with the type in `error.details.type`.
- **A type two providers claim is served by neither.** Its routes answer
  `409 resource_type_conflict` with the plugin slugs in `error.details.sources`, the index
  lists it with those slugs in `conflict` (and `label`, `source` as null), and a warning is
  logged. Nothing decides silently which one wins; disable one of the extensions, or have one
  of them use another type.

An extension can still add richer behaviour, such as preview tokens or its own caching
policy, under its own `/api/v1/{plugin-slug}/` prefix.

`ContentProviderCapableInterface` is deprecated: the index above lists a site's content
types with more than it could carry. Implement `ApiResourceProviderInterface` instead.
