# メディア管理

画像、動画、ドキュメントなどのメディアファイルを管理します。ファイルのアップロード、許可するファイルタイプやサイズ制限の設定ができます。

## メディアマスター

アップロード済みのメディアファイルを一覧表示します。以下の操作が可能です：

- グリッドまたはリスト形式でファイルを表示
- 画像、動画、ドキュメントのプレビュー
- ファイルタイプによる検索・フィルタリング
- 不要なファイルの削除

## メディアアップロード

メディアライブラリに新しいファイルをアップロードします：

- ドラッグ＆ドロップまたはクリックしてファイルを選択
- 複数ファイルの同時アップロード
- メディア設定に基づいて、許可されたファイルタイプと最大ファイルサイズが適用されます

## メディア設定

サイトのメディア処理を設定します：

| 設定 | 説明 |
|------|------|
| 許可するファイルタイプ | アップロード可能なファイル拡張子を指定（例: jpg, png, pdf, mp4） |
| 最大ファイルサイズ | 1ファイルあたりのアップロードサイズの上限を設定 |

## コマンドラインからファイルを取り込む

`dls:media:import` は、アップロード画面を使わずにローカルのファイルをメディアライブラリに登録する。たとえば、スクリプトやアシスタントが記事用に用意した画像を取り込むときに使う。

```bash
php artisan dls:media:import cover.png figure-1.jpg --as=editor@example.com
php artisan dls:media:import cover.png --as=3 --json
```

- `--as`（必須）で、アップロードを記録するメンバーを ID かメールアドレスで指定する。そのメンバーは有効で、メディアのアップロード権限を持っている必要がある。監査ログには、各アップロードがそのメンバーで記録される
- 各ファイルは管理画面からのアップロードとまったく同じに検査される。メディア設定の許可するファイル形式と最大サイズ、セキュリティの検査、SVG の無害化
- 既存のメディアと内容が同じファイルは保存し直さず、「ライブラリに登録済み」として既存のものを返す
- `--json` を付けると、ファイルごとにメディアの `id`・`name`・`type`・`width`・`height`、エディタが挿入するルート相対の `path`、絶対 URL の `url` を出す。失敗したファイルは `error` を出す
- 1 件でも失敗すると終了コードは 0 以外になる。ほかのファイルは取り込まれる

## コマンドラインからタグを扱う

`dls:media:tag:*` は、タグのページとタグ入力と同じことをするコマンド。`dls:media:import` や記事の取り込みで入ったファイルに、1 件ずつ開かずにタグを付けられる。

```bash
php artisan dls:media:tag:list
php artisan dls:media:tag:create "Front page" --as=editor@example.com
php artisan dls:media:tag:rename "Front page" "Home" --as=editor@example.com
php artisan dls:media:tag:attach Blog 12 /storage/media/abc123.png --as=editor@example.com --dry-run
php artisan dls:media:tag:detach Blog 12 --as=editor@example.com
php artisan dls:media:tag:delete Home --as=editor@example.com
```

| コマンド | すること |
| --- | --- |
| `dls:media:tag:list` | タグと、それぞれのファイル数を一覧にする（`--json` で JSON） |
| `dls:media:tag:create <name>` | タグを作る |
| `dls:media:tag:rename <tag> <new-name>` | タグの名前を変える。ファイルには付いたまま |
| `dls:media:tag:delete <tag>` | タグを消し、ファイルから外す。ファイルは残る。`--force` がなければ確認する |
| `dls:media:tag:attach <tag> <media>...` | ファイルにタグを付ける。タグがなければ作る |
| `dls:media:tag:detach <tag> <media>...` | ファイルからタグを外す。タグは残る |

- `list` 以外は `--as`（メンバー ID かメールアドレス）が要る。そのメンバーは有効で、メディアを編集する権限を持っている必要がある。監査ログには、管理画面と同じく、各変更がそのメンバーで記録される
- ファイルは、メディアの ID か、本文に出てくるパス（`/storage/media/<file>`、または完全な URL）で指定する。どれかに一致するファイルがなければ、それぞれを報告して、何も変えない
- `attach`・`detach`・`delete` は `--dry-run` を取る。変えずに、変わる内容だけを出す

## 備考

- アップロードされたファイルはサイトのストレージディレクトリに保存されます。
- ファイルタイプとサイズの制限により、悪意のあるアップロードからサイトを保護します。
