# Promise Keeper

<p align="center">
  <img src="docs/banner.svg" alt="Promise Keeper — you said next week. Next week was ambitious." width="100%">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/WordPress-6.4%2B-21759b" alt="WordPress 6.4+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-green" alt="GPLv2 or later">
  <img src="https://img.shields.io/badge/version-3.8.0-fb7185" alt="3.8.0">
</p>

Finds forgotten “coming soon” promises in your posts and reminds you how long ago you made them.

<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/promise-keeper/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Promise Keeper in your browser"></a>
</p>

<p align="center">
  <img src="docs/dashboard.png" alt="Promise Keeper report in wp-admin" width="720">
</p>

## Features

- Scans published posts and pages for “coming soon”, “next week”, and Persian cousins
- Overview, Calendars, People, and Share tabs so every board stays reachable
- Mark kept, snooze, dismiss, export CSV, hand a promise to an editor
- Follow-up drafts and a public keep stamp with preview and undo
- Optional front-end notices that never quote the original sentence
- Dashboard widget and Posts/Pages counts for the oldest open promises

WordPress.org-style notes live in [`readme.txt`](readme.txt).

## Installation

1. Copy the `promise-keeper` folder into `wp-content/plugins`.
2. Activate Promise Keeper.
3. Open **Promises** in wp-admin and run a scan.

```
./sandbox wp plugin activate promise-keeper
plugins/promise-keeper/tests/run
```

PHP 7.4, WordPress 6.4+, namespace `OneNight\PromiseKeeper`, text domain `promise-keeper`.

## License

GPLv2 or later.
