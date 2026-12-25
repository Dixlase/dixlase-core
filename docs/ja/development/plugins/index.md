# プラグイン

- [管理画面のナビゲーション](admin-navigation.md) - `config/admin/navigation.php` の項目のキー、ルートの引数、権限のキー
- [権限ガイドライン](permission-guidelines.md) - プラグイン権限の宣言とスキャンの仕組み
- [健全性スコアリングルール](health-scoring-rules.md) - リスクスコアと健全性スコアの減点ルール・閾値一覧
- [サプライチェーンメタデータ](supply-chain-metadata.md) - plugin.json / theme.json で必須の `author_id` / `authority_key_id` 宣言ガイダンス、ヘルススコア -3 点減点ルール
- [プライバシー](privacy.md) - GDPR 対応の PrivacyDataProviderInterface 実装ガイド
- [更新とロールバック](updates-and-rollback.md) - 更新・ロールバックでのマイグレーションと UpdateSeeder の扱い、作者に求めること
- [直近の再認証](recent-authentication.md) - `recent_auth` ミドルウェアでプラグインの管理画面のルートを守る方法、リンク・フォーム・スクリプトでの扱い
