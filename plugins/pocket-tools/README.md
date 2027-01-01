# Pocket Tools

<p align="center">
  <img src="docs/banner.svg" alt="Pocket Tools — a dark toolbox in wp-admin" width="100%">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/WordPress-6.4%2B-21759b" alt="WordPress 6.4+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-green" alt="GPLv2 or later">
  <img src="https://img.shields.io/badge/version-4.8.0-f5a623" alt="4.8.0">
</p>

A dark toolbox under **Tools → Pocket Tools**. Each card is its own tool, with a capability check and a nonce. Media you save stays in the library. Favorite tools live in your user meta.

<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/new-plugins/plugins/pocket-tools/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Pocket Tools in your browser"></a>
</p>

<p align="center">
  <img src="docs/demo.gif" alt="Pocket Tools bench, Make tab, and text tools" width="720">
</p>

## Screenshots

| Bench dashboard | Make |
| --- | --- |
| <img src="docs/dashboard.png" alt="Hero with tool counts and the Media shelf" width="360"> | <img src="docs/make.png" alt="QR and chart tools on the Make tab" width="360"> |

| Text | Phone |
| --- | --- |
| <img src="docs/text.png" alt="Internal stitch desk on the Text tab" width="360"> | <img src="docs/mobile.png" alt="Pocket Tools dashboard on a narrow viewport" width="360"> |

| Outline desk | Stitch desk |
| --- | --- |
| <img src="docs/outline.png" alt="Heading chips for a crooked outline" width="360"> | <img src="docs/stitch.png" alt="Hubs and unlinked posts on the stitch desk" width="360"> |

| Site pantry |
| --- |
| <img src="docs/pantry.png" alt="Leftover transients as jars on the site pantry" width="360"> |

## Features

- Bench dashboard: a strong hero with catalog counts, sticky tabs that stay above the cards, a polished empty Favorites shelf, and reduced-motion
- Tabbed toolbox (Media, Text, Make, Favorites, All, Site) so every card stays reachable; Media opens first
- Command palette with per-user stars
- Compress, WebP, or batch-compress/WebP up to eight images through `WP_Image_Editor` (originals stay)
- Duplicate finder, visual twin studio (compare extras, preview, trash unused copies, undo), unused cleanup, missing originals, where-used, heaviest files, colour sampler, generated sizes, rebuild, JPEG ladder
- Copy as JPEG, grayscale, crop and resize, rotate and flip, strip camera metadata
- Paste an image, replace a library file, a multi-step image recipe with preview and undo, pin a library image as the featured image, place a library image into post content, and swap the first picture in a post (preview and undo)
- QR from a bundled encoder, CSV → SVG chart, sideload a public URL (`wp_safe_remote_get`)
- Content-link and SEO auditor: review missing alt, empty links, empty excerpts, and a missing featured image, then fix the selected issues with preview and undo
- Heading outline desk: review heading chips, lift a late start, close skipped levels, and collapse extra H1s with preview and undo
- Internal stitch desk: see hubs beside unlinked posts, preview a mention, stitch a title link, and undo. Same-site links only — nothing is fetched
- Site pantry: leftover transients as jars, preview, empty, undo. Core update caches stay. Administrators only
- Colour, slug, regex, Base64, SHA-256, JSON, line diff, revision compare, timestamp / URL / permalink / KSES / email labs, cron, and Site pulse

## Install

1. Copy `plugins/pocket-tools` into `wp-content/plugins`.
2. Activate **Pocket Tools**.
3. Open **Tools → Pocket Tools**.

```
./sandbox wp plugin activate pocket-tools
plugins/pocket-tools/tests/run
```

PHP 7.4, WordPress 6.4+, namespace `OneNight\PocketTools`, text domain `pocket-tools`.

## Tests

Plugin PHP tests run through `./sandbox wp eval-file`. Browser tests use Playwright against the isolated sandbox on port `8948`. phpcs uses `plugins/pocket-tools/phpcs.xml`.

Playground demo data is seed-only (`seed_playground()` from `blueprint.json`). It never runs on a normal install.
