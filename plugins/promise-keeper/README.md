# Promise Keeper ⏳

<p align="center">
  <img src="docs/banner.svg" alt="Promise Keeper — you said next week" width="100%">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/WordPress-6.4%2B-21759b" alt="WordPress 6.4+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-green" alt="GPLv2 or later">
  <img src="https://img.shields.io/badge/version-5.0.0-fb7185" alt="5.0.0">
</p>

Finds forgotten “coming soon” promises in published posts and pages, then reminds you how long ago you made them. English phrases and their Persian cousins sit in one editable list. The report is a little mean on purpose.

<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/new-plugins/plugins/promise-keeper/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Promise Keeper in your browser"></a>
</p>

<p align="center">
  <img src="docs/demo.gif" alt="Promise Keeper ledger: debt clock, calendars, and the share postcard" width="720">
</p>

## Screenshots

| Ledger dashboard | Calendars |
| --- | --- |
| <img src="docs/dashboard.png" alt="Debt-clock hero above Overview, Calendars, People, and Share" width="360"> | <img src="docs/calendars.png" alt="Month timeline and thirty-day calendars" width="360"> |

| Share postcard | Public hall |
| --- | --- |
| <img src="docs/share.png" alt="Shareable SVG postcard of site-wide totals" width="360"> | <img src="docs/hall.png" alt="Public hall of kept promise titles" width="360"> |

| Phone | Newsroom |
| --- | --- |
| <img src="docs/mobile.png" alt="Promise Keeper dashboard on a narrow viewport" width="360"> | <img src="docs/newsroom.png" alt="Private newsroom with huddle and morning edition" width="360"> |

| Editorial huddle | Morning edition |
| --- | --- |
| <img src="docs/brief.png" alt="Private huddle of open promise titles" width="360"> | <img src="docs/press.png" alt="Private morning edition of promise titles" width="360"> |

## Features

- Batch scan of posts and pages (12 at a time) for English and Persian promise phrases
- Ledger dashboard: a debt-clock hero above the tabs, sticky navigation that stays above the cards, polished empty frames, and reduced-motion
- Tabbed report (Overview, Calendars, People, Share) so every board stays reachable; the list and filters sit under the tabs
- Keep, dismiss, reopen, bulk actions, snooze for 1/7/30 days or until a picked morning
- Follow-up drafts, a thirty-day plan calendar, an editorial kanban (open / snoozed / kept with preview and undo), keep-in-public stamps, point-to-the-answer pointers, retire-the-sentence rewrites, and in-content answer links with preview and undo (never quotes the original sentence)
- Hall of shame, author scoreboard, assigned editors, waiting drafts, lag and keep-speed boards, scatter, category board
- Optional public kept/owed notices (off by default), a public hall of kept titles, a private **newsroom** that combines the editorial huddle and morning edition (preview, save, undo), editorial reminders, a shareable SVG/PNG postcard, CSV, and an admin-bar ancient count
- First-run steps on the ledger: scan, keep or snooze, then huddle and go to press

## Install

1. Copy `plugins/promise-keeper` into `wp-content/plugins`.
2. Activate **Promise Keeper**.
3. Open **Promises** in wp-admin and run a scan.

```
./sandbox wp plugin activate promise-keeper
plugins/promise-keeper/tests/run
```

PHP 7.4, WordPress 6.4+, namespace `OneNight\PromiseKeeper`, text domain `promise-keeper`.

## Tests

Plugin PHP tests run through `./sandbox wp eval-file`. Browser tests use Playwright against the isolated sandbox on port `8948`. phpcs uses `plugins/promise-keeper/phpcs.xml`.

Playground demo data is seed-only (`seed_playground()` from `blueprint.json`). It never runs on a normal install.
