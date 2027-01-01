# One Night Plugins

<p align="center">
  <img src="docs/collection-banner.png" alt="One Night Plugins — four small WordPress plugins" width="100%">
</p>

<p align="center">
  <a href="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml"><img src="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml/badge.svg?branch=main" alt="Check"></a>
  <img src="https://img.shields.io/badge/WordPress-6.4%2B-21759b" alt="WordPress 6.4+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-green" alt="GPLv2 or later">
</p>

This collection was vibe-coded in one night to burn leftover AI tokens. Four small WordPress plugins, not a product.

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

## The plugins

<table>
  <tr>
    <td align="center" valign="top" width="50%">
      <a href="plugins/team-status/README.md"><img src="plugins/team-status/docs/banner.png" alt="Team Status" width="100%"></a>
      <h3><a href="plugins/team-status/README.md">Team Status</a></h3>
      <p>See who is around in wp-admin.</p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/team-status/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Team Status live"></a></p>
    </td>
    <td align="center" valign="top" width="50%">
      <a href="plugins/scroll-meter/README.md"><img src="plugins/scroll-meter/docs/banner.svg" alt="Scroll Meter" width="100%"></a>
      <h3><a href="plugins/scroll-meter/README.md">Scroll Meter</a></h3>
      <p>How far visitors actually travel down the page, in real metres.</p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/scroll-meter/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Scroll Meter live"></a></p>
    </td>
  </tr>
  <tr>
    <td align="center" valign="top" width="50%">
      <a href="plugins/pocket-tools/README.md"><img src="plugins/pocket-tools/docs/banner.svg" alt="Pocket Tools" width="100%"></a>
      <h3><a href="plugins/pocket-tools/README.md">Pocket Tools</a></h3>
      <p>A toolbox in wp-admin: compress, WebP, QR, and a few text utilities.</p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/pocket-tools/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Pocket Tools live"></a></p>
    </td>
    <td align="center" valign="top" width="50%">
      <a href="plugins/promise-keeper/README.md"><img src="plugins/promise-keeper/docs/banner.svg" alt="Promise Keeper" width="100%"></a>
      <h3><a href="plugins/promise-keeper/README.md">Promise Keeper</a></h3>
      <p>Finds forgotten “coming soon” promises and reminds you how old they are.</p>
      <p><a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/promise-keeper/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Promise Keeper live"></a></p>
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

```
plugins/team-status/tests/run
plugins/scroll-meter/tests/run
plugins/pocket-tools/tests/run
plugins/promise-keeper/tests/run
```

PHP syntax and phpcs run for all four plugins in GitHub Actions. Each plugin also builds its own zip. The frozen Team Status contract still lives in `./check 6`; on this collection branch it rejects the extra plugin folders on purpose. Collection checks use `verify`.

## Installation

1. Copy one plugin folder from `plugins/` into `wp-content/plugins`.
2. Activate it from the Plugins screen.
3. Or skip the zip and use the Playground button on that plugin’s card.

A disposable local WordPress lives outside the repo at `http://127.0.0.1:8947/wp-admin/` (`jabbar` / `maya` / `leo` / `sam`, password `vibe`).

## Contributing

PRs that keep collection `verify` and the GitHub Check workflow green are welcome. Do not change the locked contract files (`AGENTS.md`, `PLAN.md`, `check`, `sandbox`, `acceptance/`, `tools/`, `.gitignore`). Do not move the `contract` tag.

PHP 7.4, WordPress 6.4+, no npm, Composer, or build step inside a plugin.

## Changelog

Each plugin keeps its own history in `plugins/<slug>/readme.txt`. Recent:

- **Collection** — GitHub home is a four-plugin landing page with a look-inside strip
- **Team Status 2.0.0** — plugin page, subscriber REST checks, a single theme icon, refreshed screenshots
- **Scroll Meter 4.0.0** — night-stage dashboard and GitHub page
- **Pocket Tools 3.9.0** — preview stacked image edits, then undo
- **Promise Keeper 3.8.0** — keep a promise in public, then undo

## License

GPLv2 or later.
