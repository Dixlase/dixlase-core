<p align="center">
  <img src=".github/assets/social-preview.png" alt="Dixlase — Open Source CMS" width="640">
</p>

<p align="center"><strong>セキュリティを核に据えた、プラグイン拡張型のオープンソース CMS。</strong></p>

<p align="center">
  <a href="https://dixlase.org/">公式サイト</a> ·
  <a href="docs/ja/index.md">ドキュメント</a> ·
  <a href="CHANGELOG.ja.md">変更履歴</a> ·
  <a href="README.md">English</a>
</p>

<p align="center">
  <a href="https://github.com/Dixlase/dixlase-core/releases/latest"><img src="https://img.shields.io/github/v/release/Dixlase/dixlase-core?label=release" alt="Latest release"></a>
  <a href="LICENSE"><img src="https://img.shields.io/github/license/Dixlase/dixlase-core" alt="License: AGPL-3.0"></a>
  <a href="https://github.com/Dixlase/dixlase-core/actions/workflows/test.yml?query=branch%3Anext"><img src="https://github.com/Dixlase/dixlase-core/actions/workflows/test.yml/badge.svg?branch=next" alt="Tests"></a>
</p>

<p align="center">
  <a href="https://www.php.net/"><img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.3+"></a>
  <a href="https://laravel.com/"><img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13"></a>
  <a href="https://tailwindcss.com/"><img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4"></a>
</p>

**Dixlase(ディクセイラス)** は [exc-D inc.(エクシーディー)](https://exc-d.com) が開発する、オープンソース CMS です。

- 守りはコアで固め、表現はプラグイン・テーマで自由に伸ばす  
  セキュリティ・改ざん検知・権限・署名検証はコアの責任とし、表現と編集には最大限の自由を残します。コアがセキュリティを固めるからこそ、運用者や制作者はコンテンツの生成・編集・運営に集中でき、自社サイト・社内利用・受託案件・個人サイトまで幅広く使えます。
- 最小のコアと、プラグインで最大の拡張性  
  コアはセキュリティ・フロントページ編集・ユーザー / 権限管理・プラグイン API に徹し、それ以外はすべてプラグインとして提供。Dixlase 自身の標準機能も外部プラグインと同じ API で動きます。
- 長く使える設計と、AI 連携への備え  
  初期構築の手軽さより、データ構造の安定性や後方互換性など長期運営に耐える設計を優先。構造化ログや MCP のような新しい連携にも、本体を作り変えずに備えています。

---

## 🚀 特徴

- **多層的なセキュリティ**  
パスキー / メールコードによる 2 要素認証、IP 制限、ログイン通知、ロールベース権限を標準装備。
- **プラグインで組み立てるアーキテクチャ**  
コアは最小限。機能はプラグインで追加し、コア機能の多くも同じ API で実装。
- **セルフホスト対応**  
あなたのサーバーで、あなたのデータを。レンタルサーバー・VPS・専用サーバー・自社のオンプレミス環境など、どこにでも設置できます。
- **詳細な監査ログ**  
管理操作を構造化された形式で記録し、運用の透明性と説明責任を担保。
- **サイトヘルスチェック**  
セキュリティ設定・構成・運用状態を定期診断し、機械可読な形式で出力。
- **安心のセットアップ**  
インストールウィザードが環境設定・DB 接続・管理者登録・初期セキュリティまでガイド。
- **CSP 対応**  
Content Security Policy ヘッダーを標準送信し、XSS やコンテンツ改ざんから訪問者を保護。
- **プラグインの安全性**  
権限宣言・静的解析・署名検証・健全性スコアで、リスクや改ざんをインストール時に検出。

---

## 🕹️ ライブデモ

インストール不要 — Dixlase の管理画面と運用体験をブラウザ上でそのまま試せます。  
訪問者ごとに SQLite テンプレートから使い捨てインスタンスが生成され、一定時間で自動破棄されるため、何度でもリセットして試せます。  
管理画面・コンテンツ編集・プラグインインストールまで、すべて本番同様の操作感です。

ライブデモは [公式サイト](https://dixlase.org/) をご覧ください。

---

## 📦 セットアップ

Dixlase は PHP 8.3 以上で動作し、Laravel 13 の上に構築しています。

環境に合わせて以下から選んでください:

### 手動インストール(ZIP)

[GitHub Releases](https://github.com/Dixlase/dixlase-core/releases) から最新リリースの `dixlase-core.zip` をダウンロードして:

```bash
unzip dixlase-core.zip
cd dixlase-v*
```

ZIP には PHP のライブラリとビルド済みのフロントエンドアセットが入っているので、`composer install` や `npm run build` の実行は要りません。

サーバーでは、Web サーバーのドキュメントルートを `public/` にします。自分のパソコンでは、`php scripts/serve.php` でサイトを起動します。その後ブラウザでサイト URL にアクセスすると、インストールウィザードがデータベース設定・管理者アカウント作成・初期設定をガイドします。

### クイックインストールスクリプト

PHP 8.3 以上が用意されたクリーンな VPS / ベアメタル環境では、1 コマンドでインストールできます。ふつうは Composer と Node.js は要りません:

```bash
curl -sS https://install.dixlase.net | php
```

スクリプトは PHP バージョンと必要な拡張のチェック、最新リリースのダウンロード、アプリケーションキーの生成、ディレクトリパーミッションの設定、Web インストールウィザードへの URL 表示を行います。`composer install` を実行するのは、ダウンロードしたものに PHP のライブラリが入っていないときだけです。

### Docker インストーラ

Docker 環境のホストでは [Docker インストーラ](https://github.com/Dixlase/dixlase-docker-installer) を利用し、`docker compose` 経由で Dixlase を立ち上げます。前提条件と手順はインストーラリポジトリの README をご確認ください。

### Laravel Herd（macOS）

[Laravel Herd](https://herd.laravel.com) を使う場合は、`~/Herd` に Dixlase をインストールします:

```bash
cd ~/Herd
curl -sS https://install.dixlase.net | php
```

そのあとブラウザで `http://dixlase.test` を開くと、インストールウィザードが始まります。ウィザードで SQLite を選べば、データベースサーバーの用意は要りません。

### Composer create-project

PHP 8.3 以上、Composer、Node.js が用意された環境では、[Packagist](https://packagist.org/packages/dixlase/dixlase-core) からインストールできます:

```bash
composer create-project dixlase/dixlase-core dixlase
cd dixlase
php scripts/serve.php
```

`create-project` がコアのフロントエンドアセットをビルドし、同梱テーマのビルド済みのものを公開します（テーマの署名に覆われているので、ビルドし直しはしません）。そのあと `php scripts/serve.php` で、Web インストールウィザード用のローカルのサーバーを起動します。詳しくは [Composer でのインストール手順](docs/ja/installation/setup/download/composer.md)をご覧ください。

---

コア自体の開発を行う場合は、本リポジトリを clone し、[Docker インストーラ](https://github.com/Dixlase/dixlase-docker-installer) が提供する開発用 Docker スタックの利用を推奨します。開発者向けドキュメントは準備中です。

---

## 🧩 公式プラグイン

Dixlase はミニマルなコアを出荷し、以下の公式プラグインをコアと並行して保守しています。必要な機能だけを — 管理画面のプラグイン一覧から、コマンド操作や手動のファイル配置なしで — インストールできます。

| プラグイン | 概要 |
| --- | --- |
| **Dixlase Pages** | 固定ページなど、コンテンツ作成の基本機能。 |
| **Dixlase Blog** | ブログ機能。リビジョン・ゴミ箱・アイキャッチ画像のある記事、階層カテゴリとタグ、承認と通知メール・CAPTCHA に対応したコメント、検索と日付アーカイブ、関連記事、パンくずリスト、RSS フィード。 |
| **Dixlase Inquiry** | 自動返信メール・スパム対策・管理側メッセージ管理を備えたお問い合わせフォーム。 |
| **Dixlase Menus** | ヘッダー / フッター / サイドバーのメニュー構造をドラッグ&ドロップで視覚的に編集。 |
| **Dixlase SEO** | メタタグ・サイトマップ・OGP・構造化データをページ単位／サイト全体で管理。 |
| **Dixlase Cookie** | Cookie 同意の表示・記録、カテゴリ別同意、同意状態に応じたスクリプト発火。 |

公式プラグインは今後も拡充予定です。全ラインナップは [GitHub](https://github.com/Dixlase) でも確認できます。

---

## 🎨 公式テーマ

テーマはサイトの見た目と構造を決めるもので、必要に応じて切り替えられます。

- **Dixlase OnePage** — シングルページ構成に最適化された既定テーマ(ヒーロー・コンテンツビルダー・お問い合わせフォーム・フッター)。コーポレートサイトやランディングページに好適。

今後のリリースでテーマの拡充を予定しています。

---

## 📚 ドキュメント

- [プロジェクトサイト — dixlase.org](https://dixlase.org/) — 概要・ライブデモ・お知らせ
- ドキュメント — インストール・運用・開発者ガイド(準備中)
- 開発ガイド — アーキテクチャ・API リファレンス・コーディング規約(準備中)

### 開発者向けガイド

- Plugin API — プラグイン / テーマ API の境界定義(準備中)
- ソースコメントのロケール切替 — `convert-comments.sh` によるコメント言語の切り替え(準備中)

---

## 🤝 コントリビュート

> **現状**: Dixlase は初期開発期にあり、**外部からのコード Pull Request
> は受け付けていません**。コード Pull Request の受付は、コア API の
> 安定化と初期リリース後の運用状況・反響を見極め、法務レビューを経た
> コントリビューターライセンス契約 (CLA) を用意した上で開始します（時期は未定）。

それまでも **GitHub Issues** でのバグ報告・機能提案は歓迎します
(質問は連絡先のメールアドレスへ)。  
現時点のコントリビューションスコープは [CONTRIBUTING.ja.md](./CONTRIBUTING.ja.md) をご覧ください。

CLA 確定後、コントリビューションは [コピーライトポリシー](./COPYRIGHT-POLICY.ja.md)
と Dixlase CLA(全文は [CLA.ja.md](./CLA.ja.md) で公開)の対象となります。  
受付開始時には [CONTRIBUTING.ja.md](./CONTRIBUTING.ja.md) を PR ベースのコントリビューションガイドへ全面差し替えます。

---

## 📖 ガバナンス・ポリシー

- [価値の柱ガイドライン](./PILLARS.ja.md) — 各柱が何を約束し、何を約束しないか（ドラフト）
- [コントリビューションガイド](./CONTRIBUTING.ja.md) — コントリビュート方法
- [コピーライトポリシー](./COPYRIGHT-POLICY.ja.md) — デュアルライセンス方針と CLA モデルの概要
- [コントリビューターライセンス契約](./CLA.ja.md) — 策定中。外部コントリビューション受付の再開時に全文を公開
- [セキュリティポリシー](./SECURITY.ja.md) — 脆弱性の報告

---

## 📜 ライセンス

Dixlase は**デュアルライセンス**で配布されています:

- **オープンソースライセンス**: [GNU Affero General Public License v3](./LICENSE) および Dixlase プラグイン・テーマ例外条項([LICENSE-EXCEPTIONS.ja](./LICENSE-EXCEPTIONS.ja))
- **商用ライセンス**: AGPL v3 の遵守が現実的でないユースケース(クローズドソース SaaS での改変版配布など)向けに、別途商用ライセンスの提供を予定しています。

**現時点では商用ライセンスはまだ提供しておりません。**  
(雛形のみ [LICENSE-COMMERCIAL.ja](./LICENSE-COMMERCIAL.ja) に Draft として置いています。商用ライセンス提供時に内容が変更される場合があります)。  
提供開始時期や条件に関するお問い合わせは **info@dixlase.org** までご連絡ください。

ファイル全体の構成は [NOTICE.ja](./NOTICE.ja) にまとめています([English](./NOTICE))。

### プラグイン・テーマについて

文書は CC BY 4.0(文書の中のコードの例は CC0 1.0)でも、AI アシスタント向けの指示ファイル(`CLAUDE.md` など)は CC0 1.0 でも利用できます。詳しくは [LICENSE-EXCEPTIONS.ja](./LICENSE-EXCEPTIONS.ja) の第 2 部をご覧ください。

[Plugin API](./PLUGIN-API.ja.md) のみを通じて Dixlase と連携するプラグイン・テーマは派生物とはみなされず、**プロプライエタリライセンスを含む任意のライセンスで配布可能**です。詳細は [LICENSE-EXCEPTIONS.ja](./LICENSE-EXCEPTIONS.ja) をご確認ください。

### ソースコードの提供(AGPL §13)

Dixlase をサーバーで運用し、ネットワーク経由でユーザーに提供する場合、AGPL §13 により、実行中のバージョンのソースコードをユーザーが取得できる必要があります。管理画面フッターの「Source」リンクがユーザーからアクセス可能であることをご確認ください。公開 URL は環境変数 `DIXLASE_SOURCE_URL` で指定できます。

---

## 🙏 謝辞

Dixlase は、優れたオープンソースとサービスの土台の上に成り立っています。オープンソースの開発者とコミュニティに支えられて成り立つプロジェクトとして、感謝を込めてご紹介します。

**Framework & Core**

| プロジェクト | Dixlase にとっての役割 |
| --- | --- |
| [Laravel](https://laravel.com/) | PHP のモダンな Web フレームワーク。Dixlase のアプリケーションコア。 |
| [Symfony](https://symfony.com/) | PHP の再利用可能コンポーネント群。Laravel は HttpFoundation・Console・Routing など多数の Symfony コンポーネントを土台にしています。 |
| [Alpine.js](https://alpinejs.dev/) | 軽量で宣言的な JavaScript フレームワーク。フロントエンドの即応性を支えます。 |
| [Tailwind CSS](https://tailwindcss.com/) | ユーティリティファーストの CSS フレームワーク。一貫性ある UI の土台。 |

**Auth & Security**

| プロジェクト | Dixlase にとっての役割 |
| --- | --- |
| [Laravel Fortify](https://laravel.com/docs/fortify) | Laravel 公式の認証スカフォールド。ログイン・登録・2 要素認証の土台。 |
| [Laravel Passkeys](https://github.com/laravel/passkeys) | Laravel 公式のパスキー(WebAuthn)対応パッケージ。パスワードレス認証を支えます。 |
| [Cloudflare Turnstile](https://www.cloudflare.com/products/turnstile/) | プライバシーに配慮した非対話型 CAPTCHA。標準提供のドライバー。 |
| [Google reCAPTCHA](https://www.google.com/recaptcha/about/) | v2 / v3 / Enterprise を切り替えられる、もうひとつの CAPTCHA の選択肢。 |

**UI & Content**

| プロジェクト | Dixlase にとっての役割 |
| --- | --- |
| [Font Awesome](https://fontawesome.com/) | 管理画面と公式テーマで使用しているアイコンセット。 |
| [Bunny Fonts](https://fonts.bunny.net/) | プライバシー配慮型のフォント配信。Figtree の読み込みに利用。 |
| [marked](https://marked.js.org/) | 高速・軽量な Markdown パーサ。コンテンツの Markdown 描画に利用。 |
| [highlight.js](https://highlightjs.org/) | コードブロックのシンタックスハイライト。 |
| [SortableJS](https://sortablejs.github.io/Sortable/) | ドラッグ&ドロップによる並べ替え。手で順序を編集するところで利用。 |

**Build & Toolchain**

| プロジェクト | Dixlase にとっての役割 |
| --- | --- |
| [Composer](https://getcomposer.org/) | PHP パッケージマネージャ。 |
| [Node.js](https://nodejs.org/) | JavaScript ランタイム。 |
| [npm](https://www.npmjs.com/) | JavaScript パッケージマネージャ。 |
| [Vite](https://vite.dev/) | フロントエンドのビルドツール。 |
| [Docker](https://www.docker.com/) | コンテナ実行環境。 |

これらに加え、Dixlase は数多くのライブラリとツールに支えられています。すべての貢献者の皆さまへ、深く感謝いたします。

記載されている会社名・製品名・サービス名およびロゴは、各社の商標または登録商標です。掲載は各プロジェクトへの謝意を示すものであり、提携・推奨関係を示すものではありません。

---

## 🛡️ ビジョン

**安全性・公平性・透明性・拡張性・持続可能性** を土台に、  
その上に **真の自由** が花開く。  
Dixlase は、誰もが安心して自由に使える CMS を目指します。
