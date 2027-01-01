# One Night Plugins

<p align="center">
  <a href="plugins/team-status/README.md">Team Status</a>
  &nbsp;·&nbsp;
  <a href="plugins/scroll-meter/README.md">Scroll Meter</a>
  &nbsp;·&nbsp;
  <a href="plugins/pocket-tools/README.md">Pocket Tools</a>
  &nbsp;·&nbsp;
  <a href="plugins/promise-keeper/README.md">Promise Keeper</a>
</p>

<p align="center">
  <img src="docs/collection-banner.png" alt="One Night Plugins — four small WordPress plugins" width="100%">
</p>

<p align="center">
  <a href="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml"><img src="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml/badge.svg?branch=main" alt="Check"></a>
  <img src="https://img.shields.io/badge/WordPress-6.4%2B-21759b" alt="WordPress 6.4+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-green" alt="GPLv2 or later">
</p>

Four polished WordPress plugins for people who live in wp-admin: live team presence, honest scroll distance, a dark media-and-text toolbox, and a mean little archive of forgotten promises. The collection started as a one-night project to use leftover AI tokens.

## The plugins

<table>
  <tr>
    <td align="center" valign="top" width="50%">
      <a href="plugins/team-status/README.md"><img src="plugins/team-status/docs/banner.png" alt="Team Status" width="100%"></a>
      <h3><a href="plugins/team-status/README.md">Team Status</a></h3>
      <p>See who is around in wp-admin — live presence, a glass hub, and a team page.</p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/team-status/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Team Status live"></a></p>
    </td>
    <td align="center" valign="top" width="50%">
      <a href="plugins/scroll-meter/README.md"><img src="plugins/scroll-meter/docs/banner.svg" alt="Scroll Meter" width="100%"></a>
      <h3><a href="plugins/scroll-meter/README.md">Scroll Meter</a></h3>
      <p>How far visitors actually travel down the page, in real metres, plus a rewrite queue of how many stored pings fade and which heading to fix first.</p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/scroll-meter/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Scroll Meter live"></a></p>
    </td>
  </tr>
  <tr>
    <td align="center" valign="top" width="50%">
      <a href="plugins/pocket-tools/README.md"><img src="plugins/pocket-tools/docs/banner.svg" alt="Pocket Tools" width="100%"></a>
      <h3><a href="plugins/pocket-tools/README.md">Pocket Tools</a></h3>
      <p>A dark toolbox under Tools: bench dashboard, command palette, media batch jobs, twin studio, content auditor, heading outline desk, QR, charts, image recipes with undo, pin, place, or swap a library image in a post, and text labs.</p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/pocket-tools/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Pocket Tools live"></a></p>
    </td>
    <td align="center" valign="top" width="50%">
      <a href="plugins/promise-keeper/README.md"><img src="plugins/promise-keeper/docs/banner.svg" alt="Promise Keeper" width="100%"></a>
      <h3><a href="plugins/promise-keeper/README.md">Promise Keeper</a></h3>
      <p>Finds forgotten “coming soon” promises, then a ledger with a debt clock, an editorial kanban, a public hall of kept titles, a private huddle, a private morning edition of titles, can point an open promise at its answer, retire the sentence, or replace it with a link.</p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/promise-keeper/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Promise Keeper live"></a></p>
    </td>
  </tr>
</table>

## Look inside

<table>
  <tr>
    <td align="center" valign="top" width="50%">
      <a href="plugins/team-status/README.md"><img src="docs/look-team-status.png" alt="Team Status hub: six statuses and a live team list" width="100%"></a>
      <p><strong>Team Status</strong> — a glass hub in the admin bar</p>
    </td>
    <td align="center" valign="top" width="50%">
      <a href="plugins/scroll-meter/README.md"><img src="docs/look-scroll-meter.png" alt="Scroll Meter dashboard with metres scrolled and a Scroll Interest Index" width="100%"></a>
      <p><strong>Scroll Meter</strong> — metres, not pageviews</p>
    </td>
  </tr>
  <tr>
    <td align="center" valign="top" width="50%">
      <a href="plugins/pocket-tools/README.md"><img src="docs/look-pocket-tools.png" alt="Pocket Tools compress and WebP cards in wp-admin" width="100%"></a>
      <p><strong>Pocket Tools</strong> — a toolbox under Tools</p>
    </td>
    <td align="center" valign="top" width="50%">
      <a href="plugins/promise-keeper/README.md"><img src="docs/look-promise-keeper.png" alt="Promise Keeper debt clock and editorial pile" width="100%"></a>
      <p><strong>Promise Keeper</strong> — you said next week</p>
    </td>
  </tr>
</table>

## Compare

| | Team Status | Scroll Meter | Pocket Tools | Promise Keeper |
| --- | --- | --- | --- | --- |
| Where | Admin-bar hub | Front + dashboard | Tools → Pocket Tools | Promises |
| Who | `edit_posts` | Visitors (no IDs) | Editors | Editors |
| Stores | Two user meta keys | Site and post totals | User meta favorites | Options and post meta |
| Page | [`plugins/team-status/README.md`](plugins/team-status/README.md) | [`plugins/scroll-meter/README.md`](plugins/scroll-meter/README.md) | [`plugins/pocket-tools/README.md`](plugins/pocket-tools/README.md) | [`plugins/promise-keeper/README.md`](plugins/promise-keeper/README.md) |

## Tests

<p align="center">
  <a href="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml"><img src="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml/badge.svg?branch=main" alt="Check"></a>
</p>

Each plugin has its own runner:

```
plugins/team-status/tests/run
plugins/scroll-meter/tests/run
plugins/pocket-tools/tests/run
plugins/promise-keeper/tests/run
```

Coding standard (from the repo root, after `composer install` in `tools/`):

```
php tools/vendor/bin/phpcs --standard=tools/phpcs.xml plugins/team-status
php tools/vendor/bin/phpcs --standard=plugins/scroll-meter/phpcs.xml plugins/scroll-meter
php tools/vendor/bin/phpcs --standard=plugins/pocket-tools/phpcs.xml plugins/pocket-tools
php tools/vendor/bin/phpcs --standard=plugins/promise-keeper/phpcs.xml plugins/promise-keeper
```

GitHub Actions also runs PHP syntax, phpcs, and builds a zip for each plugin.

## Installation

1. Open the latest [Check workflow](https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml) run and download the zip artifact you want (`team-status`, `scroll-meter`, `pocket-tools`, or `promise-keeper`).
2. In WordPress, go to Plugins → Add New → Upload Plugin, or unzip the folder into `wp-content/plugins`.
3. Activate the plugin from the Plugins screen.

To try a plugin in the browser without installing WordPress, use **Try it live** on its card. Playground is a demo, not an installer.

You can also copy a folder from `plugins/` in this repository into `wp-content/plugins`.

## Contributing

PRs that keep the GitHub Check workflow green are welcome. Do not change the locked contract files (`AGENTS.md`, `PLAN.md`, `check`, `sandbox`, `acceptance/`, `tools/`, `.gitignore`). Do not move the `contract` tag.

PHP 7.4, WordPress 6.4+, no npm, Composer, or build step inside a plugin.

## Changelog

Each plugin keeps its own history in `plugins/<slug>/readme.txt`. Recent:

- **Collection** — GitHub home is a four-plugin landing page with a look-inside strip
- **Team Status 2.0.0** — plugin page, subscriber REST checks, a single theme icon, refreshed screenshots
- **Scroll Meter 5.0.0** — a rewrite queue of how many stored pings fade, a quieter page map with stored mileage inside it, and a measured dashboard scan
- **Pocket Tools 4.6.0** — straighten heading outlines that start too deep, skip a level, or use more than one heading 1, with preview and undo
- **Promise Keeper 4.7.0** — a private morning edition of titles, plus the huddle, hall, and kanban with preview and undo

## License

GPLv2 or later.
