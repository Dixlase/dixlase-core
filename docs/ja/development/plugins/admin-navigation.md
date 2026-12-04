# 管理画面のナビゲーション

拡張機能は `config/admin/navigation.php` から管理画面のサイドメニューに項目を足す。コアは拡張機能の起動時に、このファイルを `config('admin.navigation')` に取り込む（`AdminNavigationManagerInterface`）。

## 項目のキー

| キー | 型 | 意味 |
| --- | --- | --- |
| `text` | 文字列 | 表示名の翻訳キー |
| `icon` | 文字列 | Font Awesome のクラス |
| `route` | 文字列 | リンク先のルート名。ない項目は `children` を開く |
| `route_params` | 配列 | `route` と一緒に `route()` に渡す引数 |
| `children` | 配列 | 子の項目（キー付き） |
| `plugin_slug` | 文字列 | 拡張機能のディレクトリ名。その `config/admin/roles.php` で、誰に項目を見せるかが決まる |
| `permission_key` | 文字列 | ナビゲーションのキーから作るキーの代わりに照らす権限のキー |
| `_insert_before` / `_insert_after` | 文字列 | 新しいセクションを隣に置く上の階層のキー。位置が決まるのはそのセクションを最初に宣言したときだけ |

## ルートの引数

`route_params` を書くと、引数を取るルート（レコードごとの一覧画面など）にリンクできる。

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

`route_params` のある項目は、ルート名**と**名前付きの引数がすべてリクエストと合うときだけ、今いるページとして表示される。そのため、1 つのルートを共有する複数の項目を区別できる。拡張機能のルート（`my-extension::admin…`）では、子のどれかが今いるページなら、そのセクションは開く。

## 権限のキー

サイドメニューは、ふだんはナビゲーションのキーから作ったキーを照らす。セクションは `section`、その子は `section.child`。どのキーにも、拡張機能の `config/admin/roles.php` に項目が要る。

保存しているレコードごとに起動時にセクションを足す拡張機能は、そのキーを前もって書けない。各セクションに同じ `permission_key` を付けると、子のキーはそこから作られる（`entries.index`、`entries.create`）。

```php
'news' => [
    'text' => 'News',
    'icon' => 'fas fa-fw fa-newspaper',
    'plugin_slug' => 'MyExtension',
    'permission_key' => 'entries',
    'children' => [ /* index, create … */ ],
],
```

`permission_key` はセクション、その子、孫で使える。サイドメニューの編集での非表示と並べ替えは、引き続きナビゲーションのキーを使うので、セクションごとの状態はそれぞれ残る。
