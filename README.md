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

This collection was vibe-coded in one night to burn leftover AI tokens. It is a sandbox and a handful of small WordPress plugins, not a product. **Team Status** grew a real UI; **Scroll Meter**, **Pocket Tools**, and **Promise Keeper** joined the party on a later night.

See who is around in wp-admin. Live presence, emoji statuses, a glass hub, and a team page — without a settings screen or a new database table.

<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/team-status/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try it live in your browser"></a>
</p>

<p align="center">
  <img src="plugins/team-status/docs/demo.gif" alt="Team Status hub, team page, and Users column" width="720">
</p>

## Plugins

- **Team Status** (`plugins/team-status`): people with `edit_posts` can see who is online in wp-admin and pick an emoji status.
- **Scroll Meter** (`plugins/scroll-meter`): measures how far visitors scroll, in real meters, and jokes about a Scroll Interest Index.
- **Pocket Tools** (`plugins/pocket-tools`): a toolbox under Tools — compress, WebP, QR, charts, sideload, and a few text utilities.
- **Promise Keeper** (`plugins/promise-keeper`): finds forgotten “coming soon” promises (English and Persian) and jokes about how old they are.

## Features

| Hub | This week |
| --- | --- |
| <img src="plugins/team-status/docs/hub-panel.png" alt="Two-column glass hub with Status, Team, reactions, and a light/dark toggle" width="360"> | <img src="plugins/team-status/docs/hub-week.png" alt="Hub Week tab with a seven-day team activity board" width="360"> |

<p align="center">
  <img src="plugins/team-status/docs/team-page.png" alt="Users → Team grid with local time, DND, last seen, You, and the week board" width="720">
</p>

- **Admin-bar hub** with a live presence dot, online count, a type-to-find status switcher, a Your day strip, and a wider two-column glass panel (Status / Team / Week tabs) that follows the WordPress admin colour scheme
- **This week** — a seven-day activity board, a Team day of 24-hour tracks, and a Today briefing of who is online, out, and scheduled, in the hub and on Users → Team
- **Block editor** — a Team Status sidebar so you can see who is around (and who is on the same post) while writing; the Posts and Pages lists show the same “here” presence
- **Reactions** — a short emoji cheer on a teammate’s card, without turning the hub into chat
- **Light or dark hub** — a sun/moon toggle that stays with the same choice meta, defaulting to the glass dark panel
- **Out of office** — a date range on your card (and the Users column) so the team can see when you are away, and who is covering, without extra tables
- **More presets** (deep work, meeting, vacation, …) plus a custom emoji + label
- **Durations** — 15 minutes, 1 hour, today, this week, or a custom number of minutes — with a live countdown; **schedule** a status for later without changing the live one
- **Do not disturb** on any status; **Away** after five minutes idle
- **Users → Team** grid with search, sort, and status chips; filter the same list in the hub; **Alt+Shift+S** opens the hub
- **Recent statuses** in the hub — click one to restore it
- **Who’s editing what** — live on each card and on the Posts / Pages list, without leaking drafts you cannot read
- **Local time** on every card, plus optional timezone and working hours
- **Last seen** on offline cards, from the same presence stamp
- **You** badge on your own card, pinned first in every list so the list is easy to scan
- Dashboard widget with search, sort, and a link to the Team page, plus a Status column on the Users screen that shows DND and last seen

Offline people show as Offline, with when they were last seen. Their chosen status stays hidden until they come back. Only `edit_posts` takes part; subscribers see nothing.

## Scroll Meter

<p align="center">
  <img src="plugins/scroll-meter/docs/banner.svg" alt="Scroll Meter" width="720">
</p>
<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/new-plugins/plugins/scroll-meter/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Scroll Meter in your browser"></a>
</p>
<p align="center">
  <img src="plugins/scroll-meter/docs/dashboard.png" alt="Scroll Meter dashboard with distance, landmarks, daily chart, and badges" width="720">
</p>

How far did people actually travel down the page? Scroll Meter converts CSS pixels to centimetres using the CSS reference pixel, adds that up site-wide, and then makes the only reasonable comparison: your visitors versus the Eiffel Tower, Milad Tower, Everest, and a marathon.

The **Scroll Interest Index** is tongue-in-cheek. The more someone scrolls, the more “interested” they obviously are.

- REST beacon with a nonce, a rate limit, and no cookies or personal data
- Administrators, Do Not Track, and Global Privacy Control are skipped; editors can pause the beacon on a single post
- Tabbed report (Overview, Calendars, Posts, Share) so the boards stay reachable; totals, the leaderboard, and reading heat stay under the tabs
- Per-post leaderboard, daily chart, badges, optional “you scrolled 4.2 m” toast, a reading progress bar with remaining metres, a local continue button, and heading jumps, a “this page is N meters tall” note, and a post-mileage badge (all off by default)
- Depth histogram (glance → ending), a Scroll column on Posts and Pages, and an editor metabox with a per-post pause and a two-lead reading experiment
- Reading experiment: one of two leads per view (`wp_rand`, no cookie); dashboard compares A vs B metres; totals only, never who saw which
- This week versus last week, hour-of-day chart, daypart mix, CSS-width viewport buckets, weekday heatmap, next-landmark remainder, posts vs pages, a streak, quiet days, a thirty-day calendar, a twelve-month year strip, a category board, a writing-age board, a words-versus-metres scatter, a silent-posts board of writing with no miles yet, a completion funnel of how many posts reached each depth, a stickiness board of metres per ping, a density board of metres per thousand words, abandoned reads, finishers, post-author board, quiet-refusal counts, word-count buckets, a days-to-landmark forecast, the next badge, a shareable SVG/PNG postcard, a per-post reading heat map, an animated landmark journey, CSV export, and an admin-bar total

```
./sandbox wp plugin activate scroll-meter
plugins/scroll-meter/tests/run
```

PHP 7.4, WordPress 6.4+, namespace `OneNight\ScrollMeter`, text domain `scroll-meter`.

## Pocket Tools

<p align="center">
  <img src="plugins/pocket-tools/docs/banner.svg" alt="Pocket Tools" width="720">
</p>
<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/new-plugins/plugins/pocket-tools/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Pocket Tools in your browser"></a>
</p>
<p align="center">
  <img src="plugins/pocket-tools/docs/dashboard.png" alt="Pocket Tools cards for media, QR, chart, colour, and cron" width="720">
</p>

A dark toolbox under **Tools → Pocket Tools**. Each card is its own tool, with a capability check and a nonce. Media you save stays in the library. Favorite tools live in your user meta. Tabs keep Media, Text, Make, and Site apart so the page is not a mile of cards; Media opens first.

- Compress, WebP, or batch-compress/WebP up to eight images through `WP_Image_Editor` (originals stay)
- Duplicate image finder: same original bytes among recent library files, preview only
- Unused image cleanup: preview orphans, optional trash, never force-delete
- Missing files: recent images whose original is gone from disk, preview only
- Where used: parent post, featured slot, and content mention among recent images; titles only
- Heaviest files: original bytes among recent images, preview only
- Colour sampler: downsample a recent image and show the common hex buckets; originals stay
- Generated sizes: original plus WordPress intermediates, preview only
- Rebuild sizes: regenerate WordPress intermediates from the original; originals stay
- JPEG quality ladder: dry-run sizes at four qualities; originals stay, nothing is saved to the library
- Copy as JPEG: write a JPEG copy through the WordPress image editor; originals stay
- Grayscale copy: write a grayscale copy through GD; originals stay
- Crop and resize: write a copy at a new size or crop box; originals stay
- Rotate and flip: write a turned or mirrored copy; originals stay
- Strip camera metadata: re-encode a copy so EXIF does not come along; originals stay
- Alt text clinic for recent images missing alternative text
- QR codes from a bundled encoder — no external API
- CSV → SVG chart, with SVG and PNG download
- Sideload a public http(s) URL into the Media Library (`wp_safe_remote_get`, size/MIME limits, private hosts refused)
- Paste an image: drop, pick, or clipboard into the Media Library; images only, 2 MB, no remote fetch
- Replace file: swap the original bytes of an existing library image; the attachment ID stays
- Image recipe: stack rotate, flip, grayscale, and JPEG, preview the result, save one copy, undo that copy; originals stay
- Colour, slug, regex, Base64, SHA-256, JSON, a line-level diff, a revision compare of stored copies, a timestamp lab, a URL lab, a permalink lab, a KSES lab, an email lab, a command palette with favorites, a read-only cron list, and a Site pulse of autoload weight

```
./sandbox wp plugin activate pocket-tools
plugins/pocket-tools/tests/run
```

PHP 7.4, WordPress 6.4+, namespace `OneNight\PocketTools`, text domain `pocket-tools`.

## Promise Keeper

<p align="center">
  <img src="plugins/promise-keeper/docs/banner.svg" alt="Promise Keeper" width="720">
</p>
<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/new-plugins/plugins/promise-keeper/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Promise Keeper in your browser"></a>
</p>
<p align="center">
  <img src="plugins/promise-keeper/docs/dashboard.png" alt="Promise Keeper report of overdue coming-soon promises" width="720">
</p>

A slightly rude editorial assistant. It scans posts and pages for “coming soon”, “next week”, “part 2 is on the way”, “stay tuned”, and Persian cousins like «به‌زودی» and «منتظر باشید», then tells you: **You made this promise 3 years ago.**

- Batch scan so a large archive does not time out; saving a post rescans that post
- Highlighted sentence, post link, mark kept / snooze 1–30 days or until a picked day / dismiss / reopen
- Search, age buckets, author filter, post vs page chips, phrase chips, kept/dismissed archive, bulk keep/dismiss, and a CSV of the open list
- Tabbed report (Overview, Calendars, People, Share) so the boards stay reachable; the promise list and filters stay under the tabs
- Assign an editor who is supposed to keep a promise (distinct from the byline); click a name to filter; titles only, never the sentence
- Schedule a follow-up for a morning on the next thirty days (distinct from snooze); click a square to filter; the original promise stays open until that follow-up publishes; titles only, never the sentence
- Keep a promise in public: write what shipped, preview the stamp, save it on the post, undo to reopen; never quotes the original sentence
- Promises column on Posts and Pages, a hall of shame, an author scoreboard, an assignee board, repeat-offender posts, year and month chips, a snoozed archive, snoozes waking this week, a thirty-day wake calendar, a thirty-day kept calendar, a category board of open promises, follow-up drafts that keep a promise when published, a waiting board of unpublished follow-ups, a words-versus-overdue scatter, a time-to-keep lag board, an author keep-speed board, a month timeline of when you promised, editorial reminders you can postpone until tomorrow, a this-week kept strip, a debt clock of overdue days, a shareable totals postcard, an optional public kept notice (off by default), an optional public owed notice (off by default), and an ancient count in the admin bar that opens that filter
- Editable phrase list
- Dashboard widget of the oldest broken promises
- Block editor sidebar (and a classic meta box) while you write

```
./sandbox wp plugin activate promise-keeper
plugins/promise-keeper/tests/run
```

PHP 7.4, WordPress 6.4+, namespace `OneNight\PromiseKeeper`, text domain `promise-keeper`.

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

Plugin extras: `plugins/team-status/tests/run`, `plugins/scroll-meter/tests/run`, `plugins/pocket-tools/tests/run`, `plugins/promise-keeper/tests/run`

Phases 4 and 5 also run the Playwright tests in `acceptance/browser.spec.js`. Phase 6 checks that this README, the GitHub workflow, and the plugin readme exist.

## FAQ

**Who can see the team?** Anyone with `edit_posts`. Sam (subscriber) cannot.

**Where is the data stored?** Two user meta keys: `_team_status_choice` and `_team_status_seen`. Extra flags (DND, idle) live inside the choice array. Uninstall deletes both keys.

**Does it call home?** No. No telemetry, no Gravatar, no front end.

**What is in the live demo?** Maya is in deep work with DND, a Tehran clock, a reaction, and a post she is editing. Leo is on lunch, already offline, out of office, so last seen and OOO both show.

## Roadmap

See [`plugins/team-status/ROADMAP.md`](plugins/team-status/ROADMAP.md).

## Contributing

PRs that keep `./check 6` green are welcome. Stay inside `plugins/team-status/`, `plugins/scroll-meter/`, `plugins/pocket-tools/`, `plugins/promise-keeper/`, this README, and `.github/workflows/`. Do not change the locked contract files.

```
plugins/team-status/tests/run
./check 6
```

PHP 7.4, WordPress 6.4+, namespace `OneNight\TeamStatus`, text domain `team-status`. No npm, Composer, or build step inside the plugin.

## Changelog

Plugin history lives in [`plugins/team-status/readme.txt`](plugins/team-status/readme.txt). Recent:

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
