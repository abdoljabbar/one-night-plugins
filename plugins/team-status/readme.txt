=== Team Status ===
Contributors: abdoljabbar
Tags: admin, status, team, presence, emoji
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See who is online in wp-admin and what they are up to. Pick an emoji status; online and offline are detected automatically.

== Description ==

People who work in the same WordPress admin can see who is online and pick a short status. Online and offline are detected from last seen, not from a manual toggle.

Only users with the `edit_posts` capability take part. Everyone else sees nothing and gets no access. The plugin appears in wp-admin only: a glass admin-bar hub, a dashboard widget, a Users → Team page, a full-screen Team wall, a column on the Users screen, and a presence card on profile and user-edit screens.

The six core statuses stay in this order:

* Around
* Back soon
* Do not disturb
* In a call
* Shipping
* Lunch

More presets (deep work, writing, on call, meeting, commuting, vacation, out sick, away) live under “More statuses”, and anyone can set a custom emoji plus a short label.

A person can add a one-line note (up to 60 characters) and an optional duration: 15 minutes, 30 minutes, 1 hour, 2 hours, 4 hours, until the end of today, until the end of this week, or a custom number of minutes between 15 and 10080. A countdown shows on the hub chip and on each card. Checking Do not disturb puts a DND badge on that person without changing their status. Quiet after hours keeps a Quiet badge while they are still online once their working window has ended, without turning on Do not disturb. After five minutes idle the status becomes Away and restores on the next mouse move.

Offline people are shown as Offline; their chosen status and note stay hidden until they return. The card still shows when they were last seen.

Someone is online when they were last seen at most 180 seconds ago. Heartbeat in a background tab slows down, so a shorter window would flicker. Logging out makes the person offline immediately.

A current-week activity board in the hub Week tab and on Users → Team shows recent status changes, scheduled statuses, working hours (including a different window or a day off), and out-of-office ranges for the team, with a Today briefing at the top and a Coming up list on the Team pane, without extra database tables. The hub Status pane has a type-to-find field so extra presets can be applied without adding locked status buttons. The block editor has a Team Status sidebar so presence stays visible while writing, and the Posts and Pages lists show who is on each post. Teammates can send a short emoji reaction that lasts four hours. The hub itself can switch between the original dark glass panel and a light appearance. An out-of-office date range shows an OOO badge on cards and the Users column until the last day passes, and can name a teammate who is covering. A shared team note sits at the top of the Team pane as a site option, without extra user meta. Up to three blockers sit on your card and a Team pane strip, inside the same choice meta. You can claim the post you are driving and hand it off to a teammate; they take or pass it from the Status pane, still inside the same choice meta. A first-run guide walks a new teammate through a status, working hours, and where they work, still inside the same choice meta.

This version does not include a front-end display, chat, notifications, or a network-wide multisite view.

== Installation ==

1. Copy the `team-status` folder into `wp-content/plugins`.
2. Activate Team Status from the Plugins screen.
3. Open the dashboard as a user who can edit posts. The team widget and the admin bar hub should appear.

== Frequently Asked Questions ==

= Who can see the team? =

Users with `edit_posts`. Subscribers and anyone else without that capability see no admin bar item, no widget, no script, and no REST access.

= Where is the data stored? =

Two user meta keys: `_team_status_choice` (status, note, expiry, and flags such as DND) and `_team_status_seen` (last seen time). Deleting the plugin removes both.

= How many people can be listed? =

At most 50 users with `edit_posts`.

= Is there a keyboard shortcut? =

Alt+Shift+S opens and closes the hub.

= What does the Playground demo include? =

Demo teammates: Maya in deep work with DND, working hours, a reaction, and a post she is editing; Leo on lunch, already offline and out of office with Maya covering, so last seen, OOO, and cover all show. The Week board is seeded with a few past statuses so every day is not empty. That seed is only for Playground and screenshots.

== Screenshots ==

1. The two-column glass hub — pick a status, see the team, react, and switch light or dark.
2. Users → Team: a card grid with search, sort, and the week board.
3. Status pills on the Users screen, including DND, last seen, and out of office.

== Changelog ==

= 2.0.0 =
* Release wrap: plugin documentation on its own page, subscriber REST checks, and a theme toggle that cannot show both icons.
* Refreshed hub, Team page, Users, and Playground screenshots plus the demo GIF.
* Custom status label and per-weekday hour fields now have accessible names.
* Heartbeat reuses the team roster inside a request after a choice or last-seen write.

= 1.84.0 =
* Get started: a first-run guide for status, hours, and where you work, without extra meta.

= 1.83.0 =
* Driving a post: claim the post you are finishing and hand it off to a teammate, without extra meta.

= 1.82.0 =
* Clearer Week pane: the week board first, then Now / Together / Around boards, without hiding a feature.

= 1.81.0 =
* Quiet after hours: a Quiet badge once working hours end, without turning on Do not disturb or extra meta.

= 1.80.0 =
* Clearer Status pane: Save stays next to your status, then Now / Away / Work, without hiding a control.

= 1.79.0 =
* Handover: a note for the teammate covering you while you are out, without extra meta.

= 1.78.0 =
* Clearer Team pane: people first, then Now / Together / Around boards, without hiding a feature.

= 1.77.0 =
* Team wall: a full-screen live board for a TV or kiosk, without extra meta.

= 1.76.0 =
* Blockers: up to three things you are stuck on, on cards and a Team pane strip, without extra meta.

= 1.75.0 =
* Skills: PHP, JS, design, docs, or infra, as a roster filter, without extra meta.

= 1.74.0 =
* Team note: a shared line on the Team pane, as a site option, without extra meta.

= 1.73.0 =
* Squads: engineering, design, product, support, or ops, as a roster filter, without extra meta.

= 1.72.0 =
* Focus rooms: named rooms teammates can join together, on cards and a Team pane board, without extra meta.

= 1.71.0 =
* Who's in this week: each teammate across the seven days, from hours, weekday hours, out of office, holidays, and on-call, without extra meta.

= 1.70.0 =
* On call: a shared rotation of who is covering, on cards, the week board, and the team calendar, without extra meta.

= 1.69.0 =
* Where we work: office, home, remote, or traveling as a four-column board, from the same working-from choice, without extra meta.

= 1.68.0 =
* Shared this week: each day’s overlapping working window, from hours, weekday hours, out of office, and holidays, without extra meta.

= 1.67.0 =
* Team holidays: shared days off on the week and month boards, in the calendar download, and they pause shared hours, without extra meta.

= 1.66.0 =
* Team calendar: download out of office and scheduled statuses as an iCalendar file, without extra meta.

= 1.65.0 =
* Shared hours: today’s overlapping working window for the team, on the hub Team pane and Users → Team, without extra meta.

= 1.64.0 =
* Weekday hours: a different window or a day off, drawn on the week board, without extra meta.

= 1.63.0 =
* Back at: when a teammate returns, from duration, out of office, or daytime hours, on cards, the Users column, and a Team pane strip, without extra meta.

= 1.62.0 =
* Routines: save up to three one-click combos of status, duration, and Do not disturb, without extra meta.

= 1.61.0 =
* Need help: ask to be interrupted, inverse of Do not disturb, on cards, the Users column, and a Team pane strip, without extra meta.

= 1.60.0 =
* Today's focus: a daily line that survives status changes, on cards and a Team pane strip, without extra meta.

= 1.59.0 =
* Working with: name a teammate you are pairing with, on cards, the Users column, and a Team pane strip, without extra meta.

= 1.58.0 =
* Comments list: who is editing the parent post, on edit-comments.php, from the existing screen meta.

= 1.57.0 =
* This month: out of office and scheduled statuses on a month grid, on the hub Week pane and Users → Team, from the existing history.

= 1.56.0 =
* Scenes: one-click Deep work, Meeting, Call, Lunch, or Back around — status, duration, and DND together, without extra meta.

= 1.55.0 =
* Activity: newest status changes this week, on the hub Week pane and Users → Team, from the existing history.

= 1.54.0 =
* Free now: who is online and interruptible, on the hub Team pane and Users → Team, without extra meta.

= 1.53.0 =
* Around the clock: one live clock per teammate timezone on the hub Team pane and Users → Team, from the existing hours meta.

= 1.52.0 =
* Working from — office, home, remote, or traveling — on cards and the Users column, without extra meta.

= 1.51.0 =
* A presence card on profile and user-edit screens, with hours and out of office, without extra meta.

= 1.50.0 =
* Working hours appear as compact bands on each day of the current-week board, from the existing choice meta.

= 1.49.0 =
* Coming up: a chronological list of this week’s scheduled statuses on the hub Team pane and Users → Team, without extra meta.

= 1.48.0 =
* Repeat a scheduled status every day or every week, stored on the same plan row inside the existing choice meta.

= 1.47.0 =
* Queue extra scheduled statuses behind the next one, stored in the existing choice meta.

= 1.46.0 =
* A Team day board of 24-hour tracks for everyone, from hours, out of office, and today’s schedule, without extra meta.

= 1.45.0 =
* Filter chips on the hub Team pane and Users → Team, from the visible roster, without extra meta.

= 1.44.0 =
* A Your day strip in the hub shows working hours, now, today’s scheduled status, and out of office, from the existing choice meta.

= 1.43.0 =
* Type to find a status in the hub. Extra presets stay off the locked six buttons.

= 1.42.0 =
* A Today briefing on the Week tab and Users → Team lists who is online, out of office, and scheduled, from the existing choice meta.

= 1.41.0 =
* The Posts and Pages lists show who is currently on a post, using the same screen flag and without leaking drafts.

= 1.40.0 =
* Scheduled statuses land on the current-week board as a distinct chip, stored in the existing choice meta.

= 1.39.0 =
* Out of office can name a teammate covering, stored in the existing choice meta, shown on cards and the Users column.

= 1.38.0 =
* The Week board is taller and easier to read, the hub theme toggle shows one icon at a time, and Playground screenshots seed a week of activity without writing that data on activation.

= 1.37.0 =
* The Week board follows the site calendar week and paints out-of-office ranges across the days they cover.

= 1.36.0 =
* Out of office date range, stored in the existing choice meta, with an OOO badge on cards and the Users column.

= 1.35.0 =
* Light and dark hub appearance, stored in the existing choice meta. Default stays dark.

= 1.34.0 =
* Emoji reactions on teammate cards, stored in the existing choice meta for four hours.

= 1.33.0 =
* Team presence in the block editor sidebar, without extra status buttons.

= 1.32.0 =
* Seven-day team activity board in the hub Week tab and on Users → Team.

= 1.31.0 =
* Schedule a status for later; it lives in the existing choice meta and applies when due.

= 1.30.0 =
* The hub is a wider two-column panel with Status and Team tabs on small screens.

= 1.29.0 =
* The Users column shows last seen for offline people without replacing the stored status.

= 1.28.0 =
* The dashboard widget can sort the team list without reusing the hub or Team page controls.

= 1.27.0 =
* The Users column shows a DND badge without replacing the stored status.

= 1.26.0 =
* The hub team list links through to the Users → Team page.

= 1.25.0 =
* The dashboard widget links through to the Users → Team page.

= 1.24.0 =
* The dashboard widget can filter the team list, matching the hub and Team page.

= 1.23.0 =
* Copy the current status (emoji, label, and note) from the hub.

= 1.22.0 =
* The hub team list can be sorted by online, name, or role, matching the Team page.

= 1.21.0 =
* The hub header stays pinned while the panel scrolls, so Close and Skip to the team stay in reach.

= 1.20.0 =
* A close button dismisses the hub and returns focus to the admin-bar chip.

= 1.19.0 =
* A skip link jumps from the top of the hub to the team filter.

= 1.18.0 =
* The note field shows a live character count against the 60-character limit.

= 1.17.0 =
* Pressing Enter in the note field saves the status without leaving the keyboard.

= 1.16.0 =
* Hub chip and Users pills use logical padding so RTL layouts stay even.

= 1.15.0 =
* Hub buttons keep a visible keyboard focus ring. Reduced-motion now covers the whole panel.

= 1.14.0 =
* Escape clears a hub team filter before closing the panel. Empty search results are announced.

= 1.13.0 =
* Your own card stays first in the hub, widget, and Users → Team, even after sorting.

= 1.12.0 =
* The hub chip follows every core WordPress admin colour scheme, including the presence-dot ring.

= 1.11.0 =
* Filter the team list in the hub, with the same empty state as Users → Team.

= 1.10.0 =
* Custom duration in minutes, still rejecting anything outside 15–10080 (including 7).

= 1.9.2 =
* The hub keeps keyboard focus inside the panel. An empty team search explains that no one matched.

= 1.9.1 =
* Your own card is marked You in the hub, widget, and team page.

= 1.9.0 =
* Offline cards show when that person was last seen.

= 1.8.1 =
* The duration dropdown keeps the remaining window after reload, and the hub panel stays on top with keyboard focus.

= 1.8.0 =
* Local time on every card, optional timezone and working hours.

= 1.7.0 =
* Cards show which post an online colleague is editing.

= 1.6.0 =
* Recent statuses in the hub, capped at eight, stored in the existing choice meta.

= 1.5.0 =
* Do not disturb toggle and idle Away after five minutes.

= 1.4.0 =
* Users → Team page with search and sort. Alt+Shift+S opens the hub.

= 1.3.0 =
* Duration presets including today and this week, with a live countdown.

= 1.2.0 =
* Extra grouped presets and a custom emoji + label.

= 1.1.0 =
* Glass admin-bar hub, presence rings, and restyled widget and Users column.

= 1.0.0 =
* First release.
