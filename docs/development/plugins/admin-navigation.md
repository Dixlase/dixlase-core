# Admin Navigation

An extension adds items to the admin sidebar from `config/admin/navigation.php`. Core merges the file into `config('admin.navigation')` when the extension boots (`AdminNavigationManagerInterface`).

## Item keys

| Key | Type | Meaning |
| --- | --- | --- |
| `text` | string | Translation key of the label |
| `icon` | string | Font Awesome classes |
| `route` | string | Route name the item links to. An item without one opens its `children` |
| `route_params` | array | Parameters passed to `route()` with `route` |
| `children` | array | Child items, keyed |
| `plugin_slug` | string | Extension directory name. Its `config/admin/roles.php` decides who sees the item |
| `permission_key` | string | Permission key checked instead of the one derived from the navigation keys |
| `_insert_before` / `_insert_after` | string | Top-level key to place a new section next to. Only the first declaration of a section is placed |

## Route parameters

`route_params` lets an item link to a route that takes parameters, such as one list screen per record:

```php
'children' => [
    'index' => [
        'text' => 'my-extension::admin/navigation.list',
        'icon' => 'fas fa-fw fa-list',
        'route' => 'my-extension::admin.entries.index',
        'route_params' => ['type' => 'news'],
    ],
],
```

An item with `route_params` is shown as the current page only when the route name **and** every named parameter match the request, so several items that share one route are told apart. On an extension route (`my-extension::admin…`), the section opens when one of its children is current.

## Permission keys

By default the sidebar checks the key built from the navigation keys: `section` for a section, `section.child` for its child. Each key needs an entry in the extension's `config/admin/roles.php`.

An extension that adds sections at boot, one per record it stores, cannot list those keys in advance. Give each section the same `permission_key`; its children then derive from it (`entries.index`, `entries.create`):

```php
'news' => [
    'text' => 'News',
    'icon' => 'fas fa-fw fa-newspaper',
    'plugin_slug' => 'MyExtension',
    'permission_key' => 'entries',
    'children' => [ /* index, create … */ ],
],
```

`permission_key` is honoured on sections, their children and grandchildren. Hiding and reordering in the sidebar editor still use the navigation keys, so each section keeps its own state.
