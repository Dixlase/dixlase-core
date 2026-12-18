# Third-Party Licenses

Japanese: [THIRD-PARTY-LICENSES.ja.md](./THIRD-PARTY-LICENSES.ja.md)

Dixlase Core is distributed under the terms in [LICENSE](./LICENSE) and
[NOTICE](./NOTICE). This file covers third-party material that Dixlase
**redistributes as part of its own build output**, which carries obligations of
its own: each component's own licence travels with the files it covers.

## Bundled webfonts

A build writes these font files into `public/assets/build/woff2/`, and that
directory is distributed — the release archive carries it, and a core update
replaces `public/` with the copy from the new release.

| Font files | Package | Licence | Copyright |
| --- | --- | --- | --- |
| `figtree-latin-wght-normal.woff2`, `figtree-latin-ext-wght-normal.woff2` | [`@fontsource-variable/figtree`](https://fontsource.org/fonts/figtree) | [SIL Open Font License 1.1](https://openfontlicense.org/) | Copyright 2022 The Figtree Project Authors |
| `fa-solid-900.woff2`, `fa-regular-400.woff2`, `fa-brands-400.woff2`, `fa-v4compatibility.woff2` | [`@fortawesome/fontawesome-free`](https://fontawesome.com/) | Fonts: SIL Open Font License 1.1 · Icons: CC BY 4.0 · Code: MIT | Fonticons, Inc. |

**The licence texts ship with the fonts.** The build copies each package's own
licence file into `public/assets/build/licenses/`, so an operator who extracts
the release archive — or who builds from a clone — has the notice next to the
files it covers. The copy is made from the package rather than from a copy kept
in this repository, so it cannot drift from the version actually bundled.

Figtree is served from the site itself rather than from a font provider, so that
no third party decides where the files come from (#1171).

## What this file does not cover yet

- **JavaScript and CSS dependencies compiled into the build output** (for
  example the Markdown parser, the drag-and-drop library and the JavaScript
  framework). They are redistributed in the bundled JS and CSS, and most are
  MIT-licensed, which also asks for its notice to be carried. Collecting those
  notices is a separate piece of work.
- **PHP dependencies under `vendor/`**, which the release archive also carries.
  Each package keeps its own licence file inside its directory, so the notice
  already travels with the code.
- **Plugins and themes**, which are distributed separately and carry their own
  licence files.

The acknowledgements table in [README.md](./README.md) credits the projects
Dixlase is built on. A credit is not a licence notice; this file and the copies
under `public/assets/build/licenses/` are.
