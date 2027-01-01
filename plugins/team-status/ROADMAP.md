# Team Status roadmap

Shipped on `team-status-pro`:

- Glass admin-bar hub, dashboard widget, Users column
- Extra presets and custom emoji + label
- Duration presets and a live countdown
- Users → Team page, search, sort, Alt+Shift+S
- Do not disturb and idle Away
- Status history in the hub (capped at eight, inside the existing choice meta)
- Who’s editing what, for online colleagues
- Optional timezone and working hours, with local time on each card
- Hub polish: duration select remembers the remaining window, panel stays on top, focus moves into the first status
- Last seen on offline cards
- You badge on your own card
- Hub keyboard focus trap; empty state for team search
- Custom duration in minutes (15–10080)
- Hub team filter, matching the team page search
- Hub chip follows all core WordPress admin colour schemes
- GitHub README contributing and changelog sections
- Your own card stays first in every team list
- Escape clears the hub team filter before closing the panel
- Playground blueprint seeds DND, hours, last seen, and who is editing
- WordPress.org screenshot-1/2/3 assets matching readme.txt
- Visible keyboard focus rings; reduced-motion covers the hub panel
- Logical padding on the hub chip and Users pills for RTL
- Enter in the note field saves the status
- Live character count on the hub note field
- Skip link from the hub to the team filter
- Close button on the hub dialog
- Sticky hub header while the panel scrolls
- Hub team list sort (online, name, role) without reusing the Team page control
- Copy current status (emoji, label, note) from the hub
- Dashboard widget team filter, without reusing hub or Team page ids
- Dashboard widget link through to Users → Team
- Hub team list link through to Users → Team
- DND badge on Users column pills, without replacing the stored status
- Dashboard widget team list sort, without reusing hub or Team page ids
- Last seen on Users column pills, without replacing the stored status
- Wider two-column hub with Status and Team tabs on small screens
- Scheduled statuses inside the existing choice meta, applied when due
- Weekly team activity timeline in the hub Week tab and on Users → Team
- Block editor sidebar with live team presence and who is on the same post
- Emoji reactions on teammate cards, inside the existing choice meta
- Light and dark hub appearance toggle, inside the existing choice meta
- Out of office date range, inside the existing choice meta
- README and WordPress.org screenshots of the two-column hub, week board, reactions, and out of office
- Out of office ranges on the current calendar week board
- Spacious week board, a single theme-toggle icon, and Playground-only week demo data
- Out-of-office cover: name a teammate covering, inside the existing choice meta
- Scheduled statuses on the current calendar week board
- Who is on a post, on the Posts and Pages list tables
- Today briefing: online, out of office, and scheduled statuses for the current day
- Type-to-find status switcher in the hub, without extra locked buttons
- Your day strip: working hours, now, today’s plan, and OOO on a 24-hour track
- Status filter chips on the hub Team pane and Users → Team
- Team day: a 24-hour track for each teammate, from hours, OOO, and today’s schedule
- Queue extra scheduled statuses behind the next one, inside the existing choice meta
- Repeat a scheduled status every day or every week, inside the existing choice meta
- Coming up: this week’s scheduled statuses on the hub Team pane and Users → Team
- Working hours as compact bands on the current-week board
- Presence card on profile and user-edit screens
- Working from: office, home, remote, or traveling, inside the existing choice meta
- Around the clock: one live clock per teammate timezone
- Free now: who is online and interruptible, from live presence
- Activity: newest status changes this week, from the existing history
- Scenes: one-click status + duration + DND from a built-in catalogue
- This month: out of office and scheduled statuses on a month grid
- Comments list: who is on the parent post, from the existing screen meta
- Working with: name a teammate you are pairing with, inside the existing choice meta
- Today's focus: a daily line that survives status changes, inside the existing choice meta
- Need help: ask to be interrupted, inverse of Do not disturb, inside the existing choice meta
- Routines: save up to three one-click combos of status, duration, and DND, inside the existing choice meta
- Back at: when a teammate returns, from duration, out of office, or daytime hours, from the existing choice meta
- Weekday hours: a different window or a day off, on the week board, inside the existing choice meta
- Shared hours: today’s overlapping working window for the team, from hours and weekday hours, without extra meta
- Team calendar: download out of office and scheduled statuses as an iCalendar file, from the existing choice meta
- Team holidays: shared days off on the week and month boards, in the calendar download, and they pause shared hours, as a site option
- Shared this week: each day’s overlapping working window, from hours, weekday hours, out of office, and holidays, without extra meta
- Where we work: office, home, remote, or traveling as a four-column board, from the same working-from choice, without extra meta
- On call: a shared rotation of who is covering, on cards, the week board, and the team calendar, without extra meta
- Who's in this week: each teammate across the seven days, from hours, weekday hours, out of office, holidays, and on-call, without extra meta
- Focus rooms: named rooms teammates can join together, on cards and a Team pane board, as a site option
- Squads: engineering, design, product, support, or ops, as a roster filter, inside the existing choice meta

Next, if they stay substantial and keep `./check 6` green:

- Leftover visual polish on the hub after those features

Not planned: front-end display, chat, notifications, a settings jungle, extra database tables.
