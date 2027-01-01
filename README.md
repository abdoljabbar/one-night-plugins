# Team Status

<p align="center">
  <img src="plugins/team-status/docs/banner.png" alt="Team Status — see who is around in wp-admin" width="100%">
</p>

<p align="center">
  <a href="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml"><img src="https://github.com/abdoljabbar/one-night-plugins/actions/workflows/check.yml/badge.svg?branch=main" alt="Check"></a>
  <img src="https://img.shields.io/badge/WordPress-6.4%2B-21759b" alt="WordPress 6.4+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-green" alt="GPLv2 or later">
</p>

This collection was vibe-coded in one night to burn leftover AI tokens. It is a sandbox and a handful of small WordPress plugins, not a product. **Team Status** is the one that grew a real UI. The full plugin page lives in [`plugins/team-status/README.md`](plugins/team-status/README.md).

See who is around in wp-admin. Live presence, emoji statuses, a glass hub, and a team page — without a settings screen or a new database table.

<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/team-status/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try it live in your browser"></a>
</p>

<p align="center">
  <img src="plugins/team-status/docs/demo.gif" alt="Team Status hub, team page, and Users column" width="720">
</p>

## Plugins

- **Team Status** (`plugins/team-status`): people with `edit_posts` can see who is online in wp-admin and pick an emoji status.

## Features

| Hub | This week |
| --- | --- |
| <img src="plugins/team-status/docs/hub-panel.png" alt="Two-column glass hub with Status, Team, reactions, and a light/dark toggle" width="360"> | <img src="plugins/team-status/docs/hub-week.png" alt="Hub Week tab with a seven-day team activity board" width="360"> |

<p align="center">
  <img src="plugins/team-status/docs/team-page.png" alt="Users → Team grid with local time, DND, last seen, You, and the week board" width="720">
</p>

- **Admin-bar hub** with a live presence dot, online count, a type-to-find status switcher, one-click scenes (status + duration + DND), a Your day strip, and a wider two-column glass panel (Status / Team / Week tabs) that follows the WordPress admin colour scheme
- **This week** — a seven-day activity board with working-hours bands, a month calendar of out of office and scheduled statuses, a Team day of 24-hour tracks, a Coming up list of scheduled statuses, a Today briefing of who is online, out, and scheduled, an Activity feed of recent status changes, Around the clock world times, and a Free now strip, in the hub and on Users → Team
- **Block editor** — a Team Status sidebar so you can see who is around (and who is on the same post) while writing; the Posts, Pages, and Comments lists show the same “here” presence
- **Reactions** — a short emoji cheer on a teammate’s card, without turning the hub into chat
- **Light or dark hub** — a sun/moon toggle that stays with the same choice meta, defaulting to the glass dark panel
- **Out of office** — a date range on your card (and the Users column) so the team can see when you are away, and who is covering, without extra tables
- **Working from** — office, home, remote, or traveling, on every card and the Users column, without extra tables
- **Working with** — name a teammate you are pairing with, on cards, the Users column, and a Team pane strip, without extra tables
- **Today’s focus** — a daily line that survives lunch and meetings, on cards and the Team pane, without extra tables
- **Need help** — ask to be interrupted, inverse of Do not disturb, on cards, the Users column, and a Team pane strip, without extra tables
- **Quiet after hours** — stay reachable during the day, then show Quiet once working hours end, without turning on Do not disturb or extra tables
- **Routines** — save up to three one-click combos of status, duration, and Do not disturb, without extra tables
- **Back at** — when a teammate returns, from duration, out of office, or daytime hours, on cards and a Team pane strip, without extra tables
- **Weekday hours** — a different window or a day off, drawn on the week board, without extra tables
- **Shared hours** — today’s overlapping working window for the team, on the hub Team pane and Users → Team, without extra tables
- **Team calendar** — download out of office and scheduled statuses as an `.ics` file, without extra tables
- **Team holidays** — shared days off on the week and month boards, in the calendar download, and they pause shared hours, without extra tables
- **Shared this week** — each day’s overlapping working window, from hours, weekday hours, out of office, and holidays, without extra tables
- **Where we work** — office, home, remote, or traveling as a four-column board, from the same working-from choice, without extra tables
- **On call** — a shared rotation of who is covering, on cards, the week board, and the team calendar, without extra tables
- **Who’s in this week** — each teammate across the seven days, from hours, weekday hours, out of office, holidays, and on-call, without extra tables
- **Focus rooms** — named rooms teammates can join together, on cards and a Team pane board, without extra tables
- **Squads** — engineering, design, product, support, or ops, as a roster filter, without extra tables
- **Team note** — a shared line on the Team pane, without extra tables
- **Skills** — PHP, JS, design, docs, or infra, as a roster filter, without extra tables
- **Blockers** — up to three things you are stuck on, on cards and a Team pane strip, without extra tables
- **Team wall** — a full-screen live board for a TV or kiosk, from the same presence, without extra tables
- **Clearer Team pane** — people first, then Now / Together / Around boards, without hiding a feature
- **Handover** — a note for the teammate covering you while you are out, without extra tables
- **Clearer Status pane** — Save stays next to your status, then Now / Away / Work, without hiding a control
- **Clearer Week pane** — the week board first, then Now / Together / Around boards, without hiding a feature
- **Driving a post** — claim the post you are finishing and hand it off to a teammate, without extra tables
- **Get started** — a three-step first-run guide for status, hours, and where you work, without extra tables
- **More presets** (deep work, meeting, vacation, …) plus a custom emoji + label
- **Durations** — 15 minutes, 1 hour, today, this week, or a custom number of minutes — with a live countdown; **schedule** a status for later, queue more behind it, and repeat daily or weekly, without changing the live one
- **Do not disturb** on any status; **Away** after five minutes idle
- **Users → Team** grid with search, sort, and status chips; filter the same list in the hub; **Alt+Shift+S** opens the hub
- **Recent statuses** in the hub — click one to restore it
- **Who’s editing what** — live on each card and on the Posts / Pages list, without leaking drafts you cannot read
- **Profile** — the same presence card on profile and user-edit screens, with hours and out of office
- **Local time** on every card, plus optional timezone and working hours
- **Last seen** on offline cards, from the same presence stamp
- **You** badge on your own card, pinned first in every list so the list is easy to scan
- Dashboard widget with search, sort, and a link to the Team page, plus a Status column on the Users screen that shows DND and last seen

Offline people show as Offline, with when they were last seen. Their chosen status stays hidden until they come back. Only `edit_posts` takes part; subscribers see nothing.

## Installation

1. Copy `plugins/team-status` into `wp-content/plugins`.
2. Activate **Team Status**.
3. Open wp-admin as anyone who can edit posts.

Or skip the zip and [try it in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/team-status/blueprint.json).

## Sandbox

A disposable local WordPress lives outside the repo and binds to localhost only.

```
./sandbox up
```

Ready at `http://127.0.0.1:8947/wp-admin/`

| User     | Role          | Password |
| -------- | ------------- | -------- |
| `jabbar` | administrator | `vibe`   |
| `maya`   | editor        | `vibe`   |
| `leo`    | author        | `vibe`   |
| `sam`    | subscriber    | `vibe`   |

```
./sandbox wp plugin activate team-status
./sandbox down
```

## Checks

`./check <phase>` verifies the contract files, PHP syntax, the coding standard in `tools/`, then the acceptance tests for that phase and every earlier one.

```
./check 1
./check 2
./check 3
./check 4
./check 5
./check 6
```

Plugin extras: `plugins/team-status/tests/run`

Phases 4 and 5 also run the Playwright tests in `acceptance/browser.spec.js`. Phase 6 checks that this README, the GitHub workflow, and the plugin readme exist.

## FAQ

**Who can see the team?** Anyone with `edit_posts`. Sam (subscriber) cannot.

**Where is the data stored?** Two user meta keys: `_team_status_choice` and `_team_status_seen`. Extra flags (DND, idle) live inside the choice array. Uninstall deletes both keys.

**Does it call home?** No. No telemetry, no Gravatar, no front end.

**What is in the live demo?** Maya is in deep work with DND, a Tehran clock, a reaction, and a post she is editing. Leo is on lunch, already offline, out of office, so last seen and OOO both show.

## Roadmap

See [`plugins/team-status/ROADMAP.md`](plugins/team-status/ROADMAP.md).

## Contributing

PRs that keep `./check 6` green are welcome. Stay inside `plugins/team-status/`, this README, and `.github/workflows/check.yml`. Do not change the locked contract files.

```
plugins/team-status/tests/run
./check 6
```

PHP 7.4, WordPress 6.4+, namespace `OneNight\TeamStatus`, text domain `team-status`. No npm, Composer, or build step inside the plugin.

## Changelog

Plugin history lives in [`plugins/team-status/readme.txt`](plugins/team-status/readme.txt). Recent:

- **2.0.0** — Release wrap: plugin page, subscriber REST checks, a single theme icon, and refreshed screenshots
- **1.84.0** — Get started: a first-run guide for status, hours, and where you work
- **1.83.0** — Driving a post: claim it, then hand it off to a teammate
- **1.82.0** — Clearer Week pane: the week board first, then grouped extras
- **1.81.0** — Quiet after hours: a Quiet badge once working hours end
- **1.80.0** — Clearer Status pane: Save next to your status, then grouped extras
- **1.79.0** — Handover: a note for the teammate covering you while you are out
- **1.78.0** — Clearer Team pane: people first, then grouped boards
- **1.77.0** — Team wall: a full-screen live board for a TV or kiosk
- **1.76.0** — Blockers: up to three things you are stuck on, on cards and a Team pane strip
- **1.75.0** — Skills: PHP, JS, design, docs, or infra, as a roster filter
- **1.74.0** — Team note: a shared line on the Team pane, as a site option
- **1.73.0** — Squads: engineering, design, product, support, or ops, as a roster filter
- **1.72.0** — Focus rooms: named rooms teammates can join together, on cards and a Team pane board
- **1.71.0** — Who’s in this week: each teammate across the seven days, from hours, out of office, holidays, and on-call
- **1.70.0** — On call: a shared rotation of who is covering, on cards, the week board, and the team calendar
- **1.69.0** — Where we work: office, home, remote, or traveling as a four-column board
- **1.68.0** — Shared this week: each day’s overlapping working window on the Week pane
- **1.67.0** — Team holidays: shared days off on the week and month boards, in the `.ics` calendar
- **1.66.0** — Team calendar: download out of office and scheduled statuses as `.ics`
- **1.65.0** — Shared hours: today’s overlapping working window for the team
- **1.64.0** — Weekday hours: a different window or a day off, on the week board
- **1.63.0** — Back at: when a teammate returns, from duration, out of office, or hours
- **1.62.0** — Routines: save up to three one-click status + duration + DND combos
- **1.61.0** — Need help: ask to be interrupted, inverse of Do not disturb
- **1.60.0** — Today’s focus: a daily line that survives status changes
- **1.59.0** — Working with: name a teammate you are pairing with
- **1.58.0** — Comments list: who is on the parent post, from the same presence
- **1.57.0** — This month: out of office and scheduled statuses on a month grid
- **1.56.0** — Scenes: one-click status + duration + DND from the hub
- **1.55.0** — Activity: this week’s newest status changes on the Week pane
- **1.54.0** — Free now: who can be interrupted, from live presence
- **1.53.0** — Around the clock: one live clock per teammate timezone
- **1.52.0** — Working from: office, home, remote, or traveling
- **1.51.0** — Presence card on profile and user-edit screens
- **1.50.0** — Working hours on the current-week board
- **1.49.0** — Coming up: this week’s scheduled statuses on the hub Team pane and Users → Team
- **1.48.0** — Repeat a scheduled status every day or every week
- **1.47.0** — Queue extra scheduled statuses behind the next one
- **1.46.0** — Team day: 24-hour tracks for everyone, from hours, OOO, and today’s schedule
- **1.45.0** — Status filter chips on the hub Team pane and Users → Team
- **1.44.0** — Your day strip: hours, now, today’s schedule, and out of office
- **1.43.0** — Type to find a status in the hub
- **1.42.0** — Today briefing: who is online, out of office, and scheduled
- **1.41.0** — See who is on a post from the Posts and Pages lists
- **1.40.0** — Scheduled statuses appear on the current-week board
- **1.39.0** — Choose a teammate to cover while you are out of office
- **1.38.0** — Spacious week board, one theme icon, and a seeded demo week
- **1.37.0** — Out of office on the current-week board
- **1.36.0** — Out of office date range
- **1.35.0** — Light and dark hub appearance toggle
- **1.34.0** — Emoji reactions on teammate cards
- **1.33.0** — Team presence in the block editor
- **1.32.0** — Weekly team activity timeline
- **1.31.0** — Schedule a status for later
- **1.30.0** — Wider two-column hub with Status and Team tabs
- **1.29.0** — Last seen on the Users column
- **1.28.0** — Sort the dashboard widget team list
- **1.27.0** — DND badge on the Users column
- **1.26.0** — Hub team list links to the Team page
- **1.25.0** — Dashboard widget links to the Team page
- **1.24.0** — Filter the dashboard widget team list
- **1.23.0** — Copy the current status from the hub
- **1.22.0** — Sort the hub team list by online, name, or role
- **1.21.0** — Hub header stays pinned while the panel scrolls
- **1.20.0** — Close button on the hub panel
- **1.19.0** — Skip link from the hub to the team filter
- **1.18.0** — Live character count on the 60-character note
- **1.17.0** — Enter in the note field saves the status
- **1.16.0** — Hub chip and Users pills follow RTL with logical padding
- **1.15.0** — Visible keyboard focus rings in the hub; reduced-motion covers the panel
- **1.14.0** — Escape clears the hub filter before closing the panel
- **1.13.0** — Your own card stays first in every team list
- **1.12.0** — Hub chip follows every core admin colour scheme
- **1.11.0** — Filter the team list in the hub
- **1.10.0** — Custom duration in minutes (15–10080)
- **1.0.0** — First release

## License

GPLv2 or later.
