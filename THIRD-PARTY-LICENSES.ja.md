# 第三者ソフトウェアのライセンス

English: [THIRD-PARTY-LICENSES.md](./THIRD-PARTY-LICENSES.md)

Dixlase Core 自体の配布条件は [LICENSE](./LICENSE) と [NOTICE](./NOTICE) に記載しています。
このファイルが扱うのは、Dixlase が**自身のビルド成果物の一部として再配布している**第三者の
素材です。再配布にはそれ自体の義務があり、各コンポーネントのライセンスは、それが対象とする
ファイルと一緒に配布される必要があります。

## 同梱している Web フォント

ビルドは次のフォントファイルを `public/assets/build/woff2/` に書き出します。このディレクトリは
配布されます。リリースのアーカイブに含まれ、コアの更新では `public/` が新しいリリースのコピーで
置き換わります。

| フォントファイル | パッケージ | ライセンス | 著作権表示 |
| --- | --- | --- | --- |
| `figtree-latin-wght-normal.woff2`、`figtree-latin-ext-wght-normal.woff2` | [`@fontsource-variable/figtree`](https://fontsource.org/fonts/figtree) | [SIL Open Font License 1.1](https://openfontlicense.org/) | Copyright 2022 The Figtree Project Authors |
| `fa-solid-900.woff2`、`fa-regular-400.woff2`、`fa-brands-400.woff2`、`fa-v4compatibility.woff2` | [`@fortawesome/fontawesome-free`](https://fontawesome.com/) | フォント: SIL Open Font License 1.1 ／ アイコン: CC BY 4.0 ／ コード: MIT | Fonticons, Inc. |

**ライセンス本文はフォントと一緒に配布されます。** ビルドが各パッケージのライセンスファイルを
`public/assets/build/licenses/` に複製するので、リリースのアーカイブを展開した運用者も、クローン
からビルドした人も、対象のファイルのとなりに告知を持つことになります。複製元はパッケージ自身で、
このリポジトリに置いたコピーではありません。実際に同梱したバージョンと食い違わないようにする
ためです。

Figtree をフォントの提供元でなくサイト自身から配信しているのは、ファイルの配信元を第三者に
決めさせないためです（#1171）。

## このファイルがまだ扱っていないもの

- **ビルド成果物にコンパイルされている JavaScript と CSS の依存**（Markdown パーサ、ドラッグ＆
  ドロップのライブラリ、JavaScript フレームワークなど）。バンドルした JS と CSS の中で再配布して
  います。多くは MIT で、MIT も告知を添えることを求めています。これらの告知をまとめるのは別の
  作業です。
- **`vendor/` 配下の PHP の依存**。リリースのアーカイブはこれも運びます。各パッケージが自身の
  ディレクトリにライセンスファイルを持っているので、告知はすでにコードと一緒に配布されています。
- **プラグインとテーマ**。別に配布され、それぞれ自身のライセンスファイルを持っています。

[README.ja.md](./README.ja.md) の謝辞の表は、Dixlase が土台にしているプロジェクトを挙げたもの
です。謝辞はライセンスの告知ではありません。告知にあたるのは、このファイルと
`public/assets/build/licenses/` 以下のコピーです。
