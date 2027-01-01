# Team Status

<p align="center">
  <img src="docs/banner.png" alt="Team Status — see who is around in wp-admin" width="100%">
</p>

<p align="center">
  <a href="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml"><img src="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml/badge.svg?branch=main" alt="Check"></a>
  <img src="https://img.shields.io/badge/WordPress-6.4%2B-21759b" alt="WordPress 6.4+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-green" alt="GPLv2 or later">
</p>

See who is around in wp-admin. Live presence, emoji statuses, a glass hub, and a team page — without a settings screen or a new database table.

<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/team-status/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try it live in your browser"></a>
</p>

<p align="center">
  <img src="docs/demo.gif" alt="Team Status hub, team page, and Users column" width="720">
</p>

**2.0.0** is the current release. Only people with `edit_posts` take part. Subscribers see nothing and get no REST access. Two user meta keys hold everything: `_team_status_choice` and `_team_status_seen`.

## Features

| Hub | This week |
| --- | --- |
| <img src="docs/hub-panel.png" alt="Two-column glass hub with Status, Team, reactions, and a light/dark toggle" width="360"> | <img src="docs/hub-week.png" alt="Hub Week tab with a seven-day team activity board" width="360"> |

<p align="center">
  <img src="docs/team-page.png" alt="Users → Team grid with local time, DND, last seen, You, and the week board" width="720">
</p>

<p align="center">
  <img src="docs/dashboard.png" alt="Dashboard widget with the live team" width="360">
  <img src="docs/users.png" alt="Users column status pills" width="360">
</p>

- **Admin-bar hub** with a live presence dot, online count, a type-to-find status switcher, one-click scenes, a Your day strip, and a two-column glass panel (Status / Team / Week)
- **This week** — a seven-day activity board with hours, a month calendar, Team day tracks, Coming up, Today, an activity feed, world times, and Free now
- **Block editor** sidebar plus Here columns on Posts, Pages, and Comments
- **Reactions**, **light or dark hub**, **out of office** with cover and handover, **working from**, **pairing**, **today’s focus**, **need help**, **quiet after hours**
- **Routines**, **Back at**, weekday hours, shared hours, team calendar (`.ics`), holidays, on call, where we work
- **Focus rooms**, **squads**, **team note**, **skills**, **blockers**, **team wall**
- **Driving a post** — claim the post you are finishing and hand it off
- **Get started** — a three-step first-run guide for status, hours, and where you work
- Six locked statuses stay in this order: Around, Back soon, Do not disturb, In a call, Shipping, Lunch
- Extra presets and a custom emoji plus a short label, durations with a live countdown, scheduled statuses, a queue, and daily or weekly repeats
- **Do not disturb** on any status; **Away** after five minutes idle
- **Users → Team** grid with search and sort; **Alt+Shift+S** opens the hub
- Offline people show as Offline with last seen; their chosen status stays hidden until they return

This version does not include a front-end display, chat, notifications, or a network-wide multisite view.

## Installation

1. Copy the `team-status` folder into `wp-content/plugins`.
2. Activate Team Status from the Plugins screen.
3. Open the dashboard as a user who can edit posts.

WordPress.org-style notes live in [`readme.txt`](readme.txt). The six screenshots in `docs/` plus `.wordpress-org/screenshot-1.png` through `screenshot-3.png` match that file.

## Test results

Plugin tests run in the sandbox WordPress at `http://127.0.0.1:8947`. Wrap-up checks in `tests/test-wrap.php` and `tests/wrap.spec.js` keep the 2.0.0 plugin page, subscriber REST, and a single theme icon green. Frozen shapes stay: six locked status keys, `[data-team-status]` count 6, `team()` / `get_status()` unchanged, minutes `7` still 400, and phase 5 still sees exactly four usermeta rows matching `%team_status%`.

```
./sandbox wp plugin activate team-status
plugins/team-status/tests/run
```

On the collection `main` branch, use collection `verify` instead of `./check 6`.

## Roadmap

See [`ROADMAP.md`](ROADMAP.md). Not planned: a settings jungle or extra database tables.

## Changelog

Plugin history lives in [`readme.txt`](readme.txt). Recent:

- **2.0.0** — Release wrap: this plugin page, subscriber REST checks, a single theme icon, and refreshed screenshots
- **2.0.0** — Custom status label and weekday hour fields have accessible names
- **2.0.0** — Heartbeat reuses the team roster inside a request
- **1.84.0** — Get started: a first-run guide for status, hours, and where you work
- **1.83.0** — Driving a post: claim it, then hand it off to a teammate
- **1.82.0** — Clearer Week pane: the week board first, then grouped extras
- **1.81.0** — Quiet after hours: a Quiet badge once working hours end

## License

GPLv2 or later.
