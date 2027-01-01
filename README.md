<p align="center">
  <a href="plugins/team-status/README.md">🟢 Team Status</a>
  &nbsp;·&nbsp;
  <a href="plugins/scroll-meter/README.md">📏 Scroll Meter</a>
  &nbsp;·&nbsp;
  <a href="plugins/pocket-tools/README.md">🧰 Pocket Tools</a>
  &nbsp;·&nbsp;
  <a href="plugins/promise-keeper/README.md">🧾 Promise Keeper</a>
</p>

# 🌙 One Night Plugins

<p align="center">
  <img src="docs/collection-banner.png" alt="One Night Plugins — four small WordPress plugins" width="100%">
</p>

<p align="center">
  <a href="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml"><img src="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml/badge.svg?branch=main" alt="Check"></a>
  <img src="https://img.shields.io/badge/WordPress-6.4%2B-21759b" alt="WordPress 6.4+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-green" alt="GPLv2 or later">
</p>

🌙☕🤖 We had some leftover AI tokens and one night to kill. We started vibe-coding for fun… and somehow ended up with four WordPress plugins! 🎉 No grand plans, just a silly experiment we loved a little too much. Grab a coffee and try them!

## ✨ The plugins

<table>
  <tr>
    <td align="center" valign="top" width="50%">
      <h3>🟢 <a href="plugins/team-status/README.md">Team Status</a></h3>
      <p>Who is actually in <code>wp-admin</code> — without opening Slack.</p>
      <img src="plugins/team-status/docs/demo.gif" alt="Team Status hub, team page, and Users column" width="100%">
      <p><a href="plugins/team-status/README.md">Plugin page</a></p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/team-status/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Team Status live"></a></p>
    </td>
    <td align="center" valign="top" width="50%">
      <h3>📏 <a href="plugins/scroll-meter/README.md">Scroll Meter</a></h3>
      <p>Pageviews lie. Metres of scroll, plus which heading to rewrite first.</p>
      <img src="plugins/scroll-meter/docs/demo.gif" alt="Scroll Meter dashboard and visitor page map" width="100%">
      <p><a href="plugins/scroll-meter/README.md">Plugin page</a></p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/scroll-meter/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Scroll Meter live"></a></p>
    </td>
  </tr>
  <tr>
    <td align="center" valign="top" width="50%">
      <h3>🧰 <a href="plugins/pocket-tools/README.md">Pocket Tools</a></h3>
      <p>A dark drawer of media and text jobs, plus a command palette, that should have been one plugin, not twelve.</p>
      <img src="plugins/pocket-tools/docs/demo.gif" alt="Pocket Tools bench, Make tab, and text tools" width="100%">
      <p><a href="plugins/pocket-tools/README.md">Plugin page</a></p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/pocket-tools/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Pocket Tools live"></a></p>
    </td>
    <td align="center" valign="top" width="50%">
      <h3>🧾 <a href="plugins/promise-keeper/README.md">Promise Keeper</a></h3>
      <p>You said “coming soon”. It kept the receipts.</p>
      <img src="plugins/promise-keeper/docs/demo.gif" alt="Promise Keeper ledger, debt clock, and share postcard" width="100%">
      <p><a href="plugins/promise-keeper/README.md">Plugin page</a></p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/promise-keeper/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Promise Keeper live"></a></p>
    </td>
  </tr>
</table>

## 👀 Look inside

<table>
  <tr>
    <td align="center" valign="top" width="50%">
      <a href="plugins/team-status/README.md"><img src="docs/look-team-status.png" alt="Team Status hub: six statuses and a live team list" width="100%"></a>
      <p><strong>🟢 Team Status</strong> — a glass hub in the admin bar</p>
    </td>
    <td align="center" valign="top" width="50%">
      <a href="plugins/scroll-meter/README.md"><img src="docs/look-scroll-meter.png" alt="Scroll Meter dashboard with metres scrolled and a Scroll Interest Index" width="100%"></a>
      <p><strong>📏 Scroll Meter</strong> — metres, not pageviews</p>
    </td>
  </tr>
  <tr>
    <td align="center" valign="top" width="50%">
      <a href="plugins/pocket-tools/README.md"><img src="docs/look-pocket-tools.png" alt="Pocket Tools compress and WebP cards in wp-admin" width="100%"></a>
      <p><strong>🧰 Pocket Tools</strong> — a toolbox under Tools</p>
    </td>
    <td align="center" valign="top" width="50%">
      <a href="plugins/promise-keeper/README.md"><img src="docs/look-promise-keeper.png" alt="Promise Keeper debt clock and editorial pile" width="100%"></a>
      <p><strong>🧾 Promise Keeper</strong> — you said next week</p>
    </td>
  </tr>
</table>

## 🧪 Tests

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

## 🛠️ How it was made

- 🌙 One leftover-token night that refused to stay one night
- 🧪 PHP 7.4, WordPress 6.4+, tests until green
- 🚫 No npm, Composer, or build step inside a plugin
- 🤖 Vibe-coded on purpose. Extra coffee. Four plugins.

## 📦 Install

1. Open the latest [Check workflow](https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml) run and download the zip you want (`team-status`, `scroll-meter`, `pocket-tools`, or `promise-keeper`).
2. In WordPress: Plugins → Add New → Upload Plugin, or unzip into `wp-content/plugins`.
3. Activate it.

Want a demo, not an install? Hit **Try it live**. Playground is a demo, not an installer.

You can also copy a folder from `plugins/` in this repository into `wp-content/plugins`.

## 📜 License

GPLv2 or later.

## Compare

| | Team Status | Scroll Meter | Pocket Tools | Promise Keeper |
| --- | --- | --- | --- | --- |
| Where | Admin-bar hub | Front + dashboard | Tools → Pocket Tools | Promises |
| Who | `edit_posts` | Visitors (no IDs) | Editors | Editors |
| Stores | Two user meta keys | Site and post totals | User meta favorites | Options and post meta |
| Page | [`plugins/team-status/README.md`](plugins/team-status/README.md) | [`plugins/scroll-meter/README.md`](plugins/scroll-meter/README.md) | [`plugins/pocket-tools/README.md`](plugins/pocket-tools/README.md) | [`plugins/promise-keeper/README.md`](plugins/promise-keeper/README.md) |

## Contributing

PRs that keep the GitHub Check workflow green are welcome. Do not change the locked contract files (`AGENTS.md`, `PLAN.md`, `check`, `sandbox`, `acceptance/`, `tools/`, `.gitignore`). Do not move the `contract` tag.

## Changelog

Each plugin keeps its own history in `plugins/<slug>/readme.txt`. Recent:

- **Collection** — leftover-token night, a live GIF on every plugin card
- **Team Status 2.0.0** — plugin page, subscriber REST checks, a single theme icon, refreshed screenshots
- **Scroll Meter 5.0.0** — a rewrite queue of how many stored pings fade, one rewrite strip instead of three stacked glances, and a quieter page map with stored mileage inside it
- **Pocket Tools 4.8.0** — leftover transients emptied from a site pantry
- **Promise Keeper 4.7.0** — a private morning edition of titles, plus the huddle, hall, and kanban with preview and undo
