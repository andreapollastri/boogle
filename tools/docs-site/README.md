# boogle.web.ap.it — the docs site

The site Netlify publishes from `docs/` is **built**, not written by hand: change the sources here, run the build,
and commit both. It shares the look and the machinery of [larapilot.web.ap.it](https://larapilot.web.ap.it/) and
[studio.web.ap.it](https://studio.web.ap.it/), in Boogle's violet.

| Source | What it is |
| --- | --- |
| `pages/*.php` | One file per page: its address, title, description, lead, social card, and body (HTML with the helpers below) |
| `partials/layout.php` | The shell of every page: head and SEO (canonical, Open Graph, Twitter, JSON-LD), header, docs sidebar and table of contents, footer, search |
| `helpers.php` | `shot()`, `shots()`, `clips()`, `term()`, `install_player()`, `code()`, `callout()`, `table()`, `cards()`, `icon()`, `logo()`, the addresses of the screenshots (`shot_url()`) and the order of the docs (`nav_sections()`) |
| `clips.php` | The clips: short scenes over the real screenshots — a camera that pans and zooms, a cursor that clicks, a caption |
| `install-steps.php` | The installation step by step, for the terminal of the home page and of the Quickstart |
| `legacy.json` | The anchors of the old one-page site (`/#install`, `/#scheduler`, `/#tour-detail`…) and the page each one lives on now |
| `assets/` | `site.css`, `site.js` (search, theme, clips, terminal), and the fonts — Geist, Geist Mono, Caveat (OFL) |
| `shots.mjs` | The screenshots: Boogle's real screens, from an instance seeded with the demo data, as PNGs in `.shots/` |
| `media.mjs` | The PNGs of `.shots/` as WebP in `docs/img/shots/` (full size and 1080 wide), and the icons from `docs/favicon.svg` |
| `og.mjs` | One 1200×630 social card per page in `docs/og/` |

## Build

```bash
cd tools/docs-site
npm install                        # sharp, playwright — only for the Node steps
php build.php                      # always: pages, search.json, sitemap.xml, robots.txt, llms.txt, llms-full.txt, manifest
node og.mjs --chrome="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"   # when a title changed
```

`php build.php` needs only PHP 8.1. It writes every page to `docs/<path>/index.html`, the search index the ⌘K dialog
reads (`docs/search.json`), `docs/assets/legacy.js` from `legacy.json`, and `og-cards.json` for `og.mjs`. It checks
every link between the pages and every old anchor, and reports each one that leads nowhere. Preview with
`php -S 127.0.0.1:8090 -t docs`, then open every page you changed in light and dark, on a laptop and on a phone.

## Screenshots

When the panel changes, take the pictures again on fresh demo data (opening an exception marks it read, so the
order matters and the data must be new):

```bash
php artisan migrate:fresh --seed --seeder=DemoSeeder && php artisan serve    # in the repository root
cd tools/docs-site
node shots.mjs --chrome=/path/to/chrome [name …]   # all of them, or only the ones named
node media.mjs
php build.php
```

`shots.mjs` opens `http://boogle.example.com` and has Chrome resolve it to `--server` (`127.0.0.1:8000`), so the
addresses on the screens read like a real installation's. It also records where the elements the clips point at are
(`boxes.json`).

## Writing a page

```php
<?php

return [
    'path' => '/docs/my-page/',               // the address; add it to nav_sections() in helpers.php
    'title' => 'My page',                     // the <title>, the h1, the sidebar and the search
    'description' => 'One sentence for search engines and the social card.',
    'lead' => 'The paragraph under the title.',
    'og' => ['title' => 'My page, {marked}', 'kicker' => 'Docs · Use'],
    'body' => function () { ?>
<h2>A section</h2>
<p>Text, with <code>code</code>.</p>
<?= code('php artisan app:update check', 'bash') ?>
<?= shot('exception', 'What the picture shows, for a screen reader', ['caption' => 'A line under it.']) ?>
<?= clips(['triage'], ['caption' => 'A line under the clip.']) ?>
<?php },
];
```

- Every `<h2>` and `<h3>` gets an id (from its text, or the `id` you give it) and an entry in the table of contents and the search. Keep the ids that `legacy.json` and other pages point at.
- Screenshots are `docs/img/shots/<name>.webp`; `shot()` reads their size, so the page never jumps, and frames them with the address they were taken at (`shot_url()`).
- A clip is a list of shots in `clips.php`. `cam` is `[scale, focus x, focus y]` and `cur` is `[x, y]`, fractions of the screenshot: when a picture is taken again and its layout moved, check the clips that use it. `site.js` plays a clip while it is on screen, pauses it for reduced motion, and gives it chapters, a timeline, pause, previous, next and full screen.
- Images of `docs/` are cached for a week under their name, so the pages ask for them with the fingerprint of their content; `/assets/*` is cached for a year, and its CSS and JS carry a hash in their address.

## Videos

The explainers and demos of the site (`docs/video/`) are rendered from `videos/`: see [videos/README.md](videos/README.md). The product sections of the home page (videos, security & GDPR, who it is for, works with) are the `mk_*()` helpers of `helpers.php`.
