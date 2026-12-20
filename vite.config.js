import { defineConfig } from 'vite';
import path from 'path';
import fs from 'fs';
import laravel from 'laravel-vite-plugin';
import liveReload from 'vite-plugin-live-reload'
import tailwindcss from '@tailwindcss/vite';

// The directory of this file. Vite's `configLoader: 'native'`, which Vite
// plans to make the default, does not provide CommonJS's `__dirname`, so the
// build would fail on a fresh install the day that default changes (#1303).
// `import.meta.dirname` is the ES module form (Node 20.11+; `engines` asks for
// 20.19+).
const rootDir = import.meta.dirname;

/**
 * The bundled webfonts whose licence has to travel with the files.
 *
 * A build emits these packages' font files into public/assets/build/woff2/,
 * and that directory is distributed: the release archive carries it, and a
 * core update replaces public/ with the copy from the new release. The licence
 * text, however, lives only inside the npm package, which is not distributed
 * -- the release workflow deletes node_modules/ before the archive is made.
 *
 * Both licences ask for the notice to accompany the files: SIL Open Font
 * License 1.1 for Figtree and for Font Awesome's fonts, CC BY 4.0 for Font
 * Awesome's icons. So the build copies each notice next to what it covers,
 * rather than the release doing it, because every build distributes those
 * fonts -- an operator who builds from a clone gets them too.
 *
 * `from` is the licence file as the package ships it; the names differ by
 * package, so neither is guessed at build time.
 */
const BUNDLED_FONT_LICENSES = [
    {
        package: '@fontsource-variable/figtree',
        from: 'LICENSE',
        to: 'figtree-OFL-1.1.txt',
    },
    {
        package: '@fortawesome/fontawesome-free',
        from: 'LICENSE.txt',
        to: 'font-awesome-free-LICENSE.txt',
    },
];

/**
 * Copy the bundled webfonts' licence texts into the build output
 *
 * A missing licence file fails the build. It means the package moved its
 * licence or dropped it, and the alternative -- a release that ships the
 * fonts and silently omits the notice -- is the defect this exists to
 * prevent (#1266).
 */
function bundledFontLicenses() {
    return {
        name: 'dixlase-bundled-font-licenses',
        apply: 'build',
        closeBundle() {
            const outDir = path.resolve(rootDir, 'public/assets/build/licenses');
            fs.mkdirSync(outDir, { recursive: true });

            for (const entry of BUNDLED_FONT_LICENSES) {
                const source = path.resolve(rootDir, 'node_modules', entry.package, entry.from);

                if (! fs.existsSync(source)) {
                    this.error(
                        `${entry.package} ships no ${entry.from}, so its licence cannot be bundled `
                        + `with the font files this build emits. Check the package for a renamed `
                        + `licence file and update BUNDLED_FONT_LICENSES in vite.config.js (#1266).`
                    );
                }

                fs.copyFileSync(source, path.join(outDir, entry.to));
            }
        },
    };
}

export default defineConfig(({ command }) => ({
    plugins: [
        // Tailwind v4 公式 Vite プラグイン。Dev mode で CSS Nesting を
        // 適切に処理し、`.hidden` と `.lg\\:flex` のような対立する
        // ユーティリティの specificity を production 同等に解決する。
        // 未登録だと、dev サーバが nested @media を含む生 CSS を返し、
        // Chrome の Nesting 処理で `.hidden` (display:none) が `.lg\\:flex`
        // の nested `display:flex` を抑え込んで、lg+ ビューポートでも
        // `class="hidden lg:flex"` の要素が非表示のままになる。
        tailwindcss(),
        bundledFontLicenses(),
        laravel({
            input: [
                'resources/src/common/css/tailwind.css',
                'resources/src/admin/js/app.js',
                'resources/src/admin/scss/style.scss',
                'resources/src/common/js/app.js',
                'resources/src/common/scss/style.scss',
                'resources/src/auth/js/dark-mode.js',
                'resources/src/install/js/dark-mode-init.js',
                'resources/src/install/js/app.js',
                'resources/src/install/scss/style.scss',
                'resources/src/components/mail-server/js/dark-mode.js',
                'resources/src/components/mail-server/js/verification-success.js',
                'resources/src/components/mail-server/js/verification-error.js',
                // ---- Theme: DixlaseOnePage (bundled default theme) ----
                // The theme's head.blade.php loads these via @vite when
                // hot file is present; without them in this input list,
                // the core dev server can't resolve theme assets and the
                // page renders with no Tailwind utilities. Prod build of
                // theme assets is still handled by the theme's own
                // vite.config.js (npm run build inside the theme dir),
                // so this addition only affects the dev server.
                'themes/DixlaseOnePage/resources/src/front/css/tailwind.css',
                'themes/DixlaseOnePage/resources/src/front/scss/style.scss',
                'themes/DixlaseOnePage/resources/src/front/js/app.js',
            ],
            refresh: [
                // デフォルトのBladeテンプレート
                'resources/views/**',
                // ストレージ内のコンテンツファイル
                'storage/app/private/plugins/**',
                'storage/app/private/themes/**',
                'storage/app/private/front/**',
            ],
        }),
        liveReload([
            // コアファイル
            rootDir + '/app/**/*.php',
            rootDir + '/config/**/*.php',
            rootDir + '/database/**/*.php',
            rootDir + '/lang/**/*.php',
            rootDir + '/routes/**/*.php',
            rootDir + '/stubs/**/*.stub',
            rootDir + '/resources/src/**/*.php',
            rootDir + '/resources/src/**/*.scss',
            rootDir + '/resources/src/**/*.js',
            // プラグイン
            rootDir + '/plugins/**/**/*.php',
            rootDir + '/plugins/**/**/*.js',
            rootDir + '/plugins/**/**/*.scss',
            // テーマ
            rootDir + '/themes/**/**/*.php',
            rootDir + '/themes/**/**/*.js',
            rootDir + '/themes/**/**/*.scss',
            // ストレージ内のコンテンツファイル（Blade, HTML, Markdown）
            rootDir + '/storage/app/private/plugins/**/*.blade.php',
            rootDir + '/storage/app/private/plugins/**/*.html',
            rootDir + '/storage/app/private/plugins/**/*.md',
            rootDir + '/storage/app/private/themes/**/*.blade.php',
            rootDir + '/storage/app/private/themes/**/*.html',
            rootDir + '/storage/app/private/themes/**/*.md',
            rootDir + '/storage/app/private/front/**/*.blade.php',
            rootDir + '/storage/app/private/front/**/*.html',
            rootDir + '/storage/app/private/front/**/*.md',
        ], {
            // Laravel が動的にコンパイルする中間ファイル群を除外
            // （ブラウザがメニュー遷移中にこれらが書き換わると、
            //  Vite の WebSocket リロード信号で navigation がキャンセルされる）
            ignored: [
                '**/storage/framework/**',
                '**/bootstrap/cache/**',
                '**/node_modules/**',
                '**/vendor/**',
                '**/.git/**',
            ],
        }),
    ],
    base: command === 'build' ? '/assets/build/' : '/', // 本番環境でのアセットのベースパス
    build: {
        manifest: 'manifest.json', // マニフェストファイルの出力先
        outDir: 'public/assets/build', // 出力先ディレクトリ
        assetsDir: '.', // アセットディレクトリ（outDir相対）

        // CSS の minify は lightningcss を使う。
        // 共通 SCSS の `:where(.dark, .dark *) &:before { ... }` のような
        // ルールに対し、Tailwind v4 が出力する CSS では空の `:where()`
        // が生成され、Vite の CSS minify 既定である esbuild がパース
        // できず毎ビルドで `Unexpected ")"` の警告を出す
        // (`@tailwindcss/typography` 0.5.x も同様の空 :where() を出す)。
        // lightningcss は forgiving-selector-list を素直に受け入れる
        // (Tailwind v4 公式推奨)。
        cssMinify: 'lightningcss',

        // lightningcss は明示しないと保守的な browserslist 既定で動き、
        // Tailwind v4 が前提とするモダン CSS (oklch() / nesting /
        // `:where()` など) に対して fallback を展開してファイルサイズが
        // 膨れる。Tailwind v4 自身が想定するモダンブラウザに揃え、
        // 不要な変換を避ける。
        cssTarget: ['chrome111', 'edge111', 'safari16.4', 'firefox128'],

        // Vite 8 bundles with Rolldown; `rollupOptions` still works as a
        // deprecated alias, so use the current name.
        rolldownOptions: {
            treeshake: {
                moduleSideEffects: true,
            },
            input: {
                tailwind: path.resolve(rootDir, 'resources/src/common/css/tailwind.css'),
                admin_js: path.resolve(rootDir, 'resources/src/admin/js/app.js'),
                admin_css: path.resolve(rootDir, 'resources/src/admin/scss/style.scss'),
                common_js: path.resolve(rootDir, 'resources/src/common/js/app.js'),
                common_css: path.resolve(rootDir, 'resources/src/common/scss/style.scss'),
                'auth-dark-mode': path.resolve(rootDir, 'resources/src/auth/js/dark-mode.js'),
                'install-dark-mode-init': path.resolve(rootDir, 'resources/src/install/js/dark-mode-init.js'),
                install_js: path.resolve(rootDir, 'resources/src/install/js/app.js'),
                install_css: path.resolve(rootDir, 'resources/src/install/scss/style.scss'),
                'mail-server-dark-mode': path.resolve(rootDir, 'resources/src/components/mail-server/js/dark-mode.js'),
                'mail-server-verification-success': path.resolve(rootDir, 'resources/src/components/mail-server/js/verification-success.js'),
                'mail-server-verification-error': path.resolve(rootDir, 'resources/src/components/mail-server/js/verification-error.js'),
            },
            output: {
                // Content-hash JS/CSS entry and chunk filenames so each
                // build that changes bytes gets a new URL. Rationale
                // (dixlase-brand 2026-09-16 incident):
                // `load_assets_from_manifest` resolves front / admin /
                // install / auth / mail-server tags through manifest.json,
                // but under the previous stable-URL scheme the resolved
                // URL never changed across deploys. Nginx also does not
                // set Cache-Control on `/assets/build/*`, so browsers
                // fell back to heuristic caching — iOS Safari in
                // particular held old `common.css` / `admin.css` /
                // `style.css` across "Clear History and Website Data",
                // and returning visitors got new HTML plus pre-change
                // CSS. Content-hashing gives every changed build a new
                // URL, so returning browsers fetch it fresh. Identical
                // builds still hash to the same filename (Vite's
                // `[hash]` is a content hash, not a build timestamp),
                // so no-op rebuilds do not churn URLs. Fonts / images
                // stay stable so the browser's font cache is not
                // invalidated on every rebuild (Vite still rewrites the
                // URL references inside built CSS if a font changes, so
                // stale font content cannot silently ship).
                //
                // JavaScript ファイル名。入力キーの末尾 `_js` は出力時に剥がす
                // (例: `admin_js` → `js/admin-<hash>.js`)。
                entryFileNames: ({ name }) => {
                    const cleaned = (name ?? '').replace(/_js$/, '');
                    return `js/${cleaned}-[hash].js`;
                },
                chunkFileNames: 'js/[name]-[hash].js',  // 動的 import 等のチャンクファイル
                // CSS / その他アセットのファイル名。CSS は末尾 `_css` を剥がして出力
                // (例: `admin_css.css` → `css/admin-<hash>.css`)。
                assetFileNames: ({ name }) => {
                    const safeName = name ?? '';
                    if (/\.css$/.test(safeName)) {
                        // Strip the `_css` disambiguation suffix from the
                        // input key, then insert `-[hash]` before `.css`
                        // so Rollup fills it with the file's content hash.
                        const cleaned = safeName.replace(/_css\.css$/, '.css');
                        return `css/${cleaned.replace(/\.css$/, '-[hash].css')}`;
                    }
                    const extension = (safeName.split('.').pop() ?? '').toLowerCase();
                    return `${extension}/${safeName}`;
                },
            },
        },
    },
    // `css.preprocessorOptions.scss.api` is gone: Vite 7 removed the legacy
    // Sass API, so the modern compiler (sass-embedded) is the only one left
    // and needs no opt-in.
    server: {
        host: '0.0.0.0',        // Docker コンテナ内で全てのインターフェースをバインド
        port: 5173,
        strictPort: true,       // ポートが使用中なら失敗する
        https: command === 'serve' ? {
            key: fs.readFileSync('/etc/ssl/private/localhost.key'),
            cert: fs.readFileSync('/etc/ssl/private/localhost.crt'),
        } : false,
        // Dev-server only (the `server` block is ignored by `vite build`).
        // Vite derives ETag / Last-Modified from the *entry* file's mtime,
        // not from the files it pulls in. Editing an @use'd partial
        // (e.g. admin/scss/_admin.scss) or a Blade file that introduces new
        // Tailwind utilities leaves the entry's mtime untouched, so the
        // browser revalidates with If-None-Match, receives 304, and keeps
        // stale CSS — even across hard reloads and fresh incognito
        // windows. no-store stops the browser caching dev responses at
        // all, so every reload gets a fresh 200 with the current output.
        headers: {
            'Cache-Control': 'no-store',
        },
        watch: {
            // Polling is a Docker-on-macOS workaround for the classic
            // "bind-mount events don't propagate into the container" problem.
            // Docker Desktop 4.6+ with VirtioFS forwards FSEvents into the
            // container, so polling is no longer required by default and is
            // a significant CPU / responsiveness tax when it's on (every
            // watched file is stat()'d on every tick). We default to
            // FSEvents and let the operator turn polling back on via
            // VITE_USE_POLLING=1 if their environment can't deliver
            // events (older Docker, gRPC-FUSE, network-mounted source, WSL2
            // hybrid mounts, etc.). Interval defaults to 500ms when polling
            // is enabled — 100ms was overly aggressive.
            usePolling: process.env.VITE_USE_POLLING === '1',
            interval: parseInt(process.env.VITE_POLLING_INTERVAL || '500', 10),
            ignored: [
                '**/node_modules/**',
                '**/.git/**',
                '**/.env',        // .env is rewritten frequently during install; watching it causes crashes
                '**/storage/framework/cache/**', // Application file cache — watching triggers a reload loop
                // Compiled Blade cache. Laravel writes here whenever it
                // compiles a Blade on demand (view:clear + first visit,
                // stale mtime, first-visit-of-that-page, `cache:clear`
                // side effects). Watching it means every such write
                // fires a `[vite] page reload` on the WebSocket, which
                // cancels the in-flight navigation and re-loads the
                // current page — the "first click after clearing cache
                // stays on the same page, second click works" symptom.
                // Source Blades are still watched for reloads via the
                // laravel-vite-plugin `refresh: ['resources/views/**']`
                // entry, so operator-driven edits still hot-reload.
                '**/storage/framework/views/**',
            ],
        },
        // HMR settings.
        // clientPort is the port the BROWSER connects to (host-side mapping).
        // It is read from VITE_HMR_CLIENT_PORT so each environment (Dev/Brand/
        // Docs/Demo/Sandbox) can map its own forwarded host port without
        // touching this file. The container itself still binds on 5173
        // internally; only the URL announced to the browser changes.
        hmr: {
            host: 'localhost',
            clientPort: parseInt(process.env.VITE_HMR_CLIENT_PORT || '5173', 10),
            protocol: 'wss',
        },
    },
    resolve: {
        alias: {
            '@': path.resolve(rootDir, 'resources/src'),
        },
    },
}));
