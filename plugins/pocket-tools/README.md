# Pocket Tools

<p align="center">
  <img src="docs/banner.svg" alt="Pocket Tools — compress, crop, QR, and a command palette" width="100%">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/WordPress-6.4%2B-21759b" alt="WordPress 6.4+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-green" alt="GPLv2 or later">
  <img src="https://img.shields.io/badge/version-3.9.0-a78bfa" alt="3.9.0">
</p>

A toolbox in wp-admin: compress images, convert to WebP, generate QR codes, chart a CSV, sideload a public file, jump with a command palette, and a few text utilities.

<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/pocket-tools/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Pocket Tools in your browser"></a>
</p>

<p align="center">
  <img src="docs/dashboard.png" alt="Pocket Tools toolbox in wp-admin" width="720">
</p>

## Features

- Lives under **Tools → Pocket Tools**, with Media, Text, Make, Favorites, All, and Site tabs
- Compress, batch compress, WebP, JPEG copy, grayscale, crop, rotate, strip metadata
- Duplicate finder, unused media cleanup, missing files, where-used, heaviest files
- Colour sampler, generated sizes, rebuild intermediates, JPEG quality ladder
- Alt text clinic, QR, CSV charts, sideload, paste an image, replace a library file
- Multi-step image recipe with preview and undo
- Site pulse, line diff, revision compare, timestamps, URLs, permalinks, KSES, email
- Command palette to jump to a tool
- Each card has its own capability check and nonce. Favorites stay in user meta.

WordPress.org-style notes live in [`readme.txt`](readme.txt).

## Installation

1. Copy the `pocket-tools` folder into `wp-content/plugins`.
2. Activate Pocket Tools.
3. Open **Tools → Pocket Tools**.

```
./sandbox wp plugin activate pocket-tools
plugins/pocket-tools/tests/run
```

PHP 7.4, WordPress 6.4+, namespace `OneNight\PocketTools`, text domain `pocket-tools`.

## License

GPLv2 or later.
