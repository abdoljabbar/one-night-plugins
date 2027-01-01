# Scroll Meter

<p align="center">
  <img src="docs/banner.svg" alt="Scroll Meter — how far did they actually travel?" width="100%">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/WordPress-6.4%2B-21759b" alt="WordPress 6.4+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/license-GPLv2%2B-green" alt="GPLv2 or later">
  <img src="https://img.shields.io/badge/version-5.0.0-2ee6c8" alt="5.0.0">
</p>

How far did people actually travel down the page? Scroll Meter converts CSS pixels to centimetres using the CSS reference pixel, adds that up site-wide, and then makes the only reasonable comparison: your visitors versus the Eiffel Tower, Milad Tower, Everest, and a marathon. Editors get one rewrite strip: how many stored pings fade, which `h2` sits in the drop, and what to rewrite first. Week-versus-week, the next landmark, and the next badge share one pace strip. Night-ride charts on Share sit on one desk. The visitor page map is one companion: remaining metres, heading jumps, stored mileage, and the progress bar live in that map. The night ride sits across the top; the map sits under it. Night-ride extras share that map or one dock. At the ending visitors still get a boarding pass of this visit.

The **Scroll Interest Index** is tongue-in-cheek. The more someone scrolls, the more “interested” they obviously are.

<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdoljabbar/one-night-plugins/main/plugins/scroll-meter/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6_Try_it_live-WordPress_Playground-21759b?style=for-the-badge" alt="Try Scroll Meter in your browser"></a>
</p>

<p align="center">
  <img src="docs/demo.gif" alt="Scroll Meter dashboard, night ride, night ferry, night harbour, night sky, boarding pass, and share postcard" width="720">
</p>

## Screenshots

| Night-stage dashboard | Editorial briefing |
| --- | --- |
| <img src="docs/dashboard.png" alt="Hero with distance, sparkline, and Scroll Interest Index" width="360"> | <img src="docs/brief.png" alt="Brief tab ranking posts by drop-off with a rewrite" width="360"> |

| Heading desk | Rewrite queue |
| --- | --- |
| <img src="docs/desk.png" alt="Heading desk naming the H2 where stored pings fade" width="360"> | <img src="docs/work.png" alt="Lost-ping rewrite queue ranking posts by how many stored pings fade" width="360"> |

| Page map | Calendars |
| --- | --- |
| <img src="docs/atlas.png" alt="Visitor page map with remaining metres, depth stops, and the progress bar inside the map" width="360"> | <img src="docs/calendars.png" alt="Thirty-day calendar and twelve-month year strip" width="360"> |

| Boarding pass | Phone |
| --- | --- |
| <img src="docs/ticket.png" alt="Boarding pass at the ending with a next-stop link" width="360"> | <img src="docs/mobile.png" alt="Scroll Meter dashboard on a narrow viewport" width="360"> |

| Share postcard | Night ride |
| --- | --- |
| <img src="docs/share.png" alt="Shareable SVG postcard of the site-wide journey" width="360"> | <img src="docs/ride.png" alt="Visitor night-ride station map on a post" width="360"> |

| Ride map | Night sky |
| --- | --- |
| <img src="docs/ride-board.png" alt="Share tab map of the named night ride" width="360"> | <img src="docs/lantern.png" alt="Visitor night sky of finishes in this browser" width="360"> |

| Constellation | Night harbour |
| --- | --- |
| <img src="docs/sky.png" alt="Share tab constellation of stored ride miles" width="360"> | <img src="docs/harbour.png" alt="Visitor night harbour after stamping every station in this browser" width="360"> |

| Harbour chart | Night ferry |
| --- | --- |
| <img src="docs/harbour-board.png" alt="Share tab harbour of stored finish rates" width="360"> | <img src="docs/ferry.png" alt="Visitor night ferry timetable with remaining minutes and the next crossing" width="360"> |

| Ferry timetable | |
| --- | --- |
| <img src="docs/ferry-board.png" alt="Share tab ferry of stored miles and crossing times" width="360"> | |


## Features

- REST beacon with a nonce, a rate limit, and no cookies or personal data
- Administrators, Do Not Track, and Global Privacy Control are skipped; editors can pause the beacon on a single post
- Night-stage dashboard: a strong hero with a fourteen-day sparkline, sticky tabs that stay above the cards, polished empty states, and reduced-motion
- Tabbed report (Overview, Brief, Calendars, Posts, Share) so every board stays reachable
- Editorial briefing: ranks recent scrolled posts by the steepest stored drop and names a rewrite. Overview glance, editor metabox, CSV. Totals only. Never a visitor
- Heading desk: names the `h2` in the fade from stored depth rates and the writing. Overview glance, editor map, CSV. Word counts and heading maps are cached per request. Totals only. Never a visitor
- Lost-ping work queue: ranks writing by how many stored pings fade, then names the heading and the rewrite. Overview glance, editor bar, CSV. Brief, desk, and work rows are cached per request. The dashboard prints the scan cost. Totals only. Never a visitor
- One rewrite strip on Overview and one rewrite desk on Brief, so the overlapping briefing, heading desk, and work queue stay reachable without three full-width copies of the same story
- One pace strip for week-versus-week, the next landmark, the pace forecast, quiet days, and the next badge
- One Share desk for the night ride, night sky, night harbour, and night ferry charts
- Per-post leaderboard, daily chart, badges, optional “you scrolled 4.2 m” toast, one page map with remaining metres, a local remaining-time estimate, heading jumps, stored mileage, and the progress bar inside that map
- Depth histogram, a Scroll column on Posts and Pages, and an editor metabox with a per-post pause, a two-lead reading experiment, mile notes at 25/50/75/100, a next-stop picker, and a drop-off atlas of stored depth rates
- Page atlas: a visitor map of the page with clickable 25/50/75/100 stops. The progress bar and stored mileage live in the map. Local UI, `textContent`, no extra beacon
- Boarding pass: at the ending, a ticket of this visit with a local SVG/PNG download and an optional next-stop link. Still draws with Do Not Track
- Next stop: pick the following post in the editor. Finishers see it on the pass. The Posts tab lists the line. Editorial only — never a visitor
- Night ride: name a line of up to eight published posts. Visitors on those pages see the stations. Finishing stamps this browser. The pass names the station and uses the next ride stop when no per-post next stop is set. Share map and Posts board use stored miles. Never a visitor
- Night sky: finishing lights a star in this browser. Open the lantern for a constellation, download a local SVG/PNG, or forget the sky. The Share tab sky is stored ride miles, never people. Local UI, `textContent`, no extra beacon
- Night harbour: the last station of the night ride is the harbour. Stamp every station in this browser to light the docks. Open the lighthouse for a harbour chart, download a local SVG/PNG, or reset the voyage. The Share tab harbour is stored finish rates, never people. Local UI, `textContent`, no extra beacon
- Night ferry: a timetable of the night ride. Each crossing is minutes from the writing (200 words a minute). This browser's stamps decide how many minutes are left and which berth is next. Open the ferry, download a local SVG/PNG, or follow Your crossing. The Share tab ferry is stored miles, never people. Local UI, `textContent`, no extra beacon
- Mile notes: four short lines that appear as a visitor crosses each depth. Local copy, `textContent`, no extra beacon
- Reading experiment: one of two leads per view (`wp_rand`, no cookie); dashboard compares A vs B metres; totals only
- This week versus last week, hour-of-day chart, daypart mix, CSS-width viewport buckets, weekday heatmap, next-landmark remainder, posts vs pages, a streak, quiet days, a thirty-day calendar, a twelve-month year strip, a category board, a writing-age board, a words-versus-metres scatter, silent posts, a completion funnel, stickiness, density, abandoned reads, finishers, post-author board, quiet-refusal counts, word-count buckets, a days-to-landmark forecast, the next badge, a shareable SVG/PNG postcard, a per-post reading heat map, an animated landmark journey, CSV export, and an admin-bar total

## Install

1. Copy `plugins/scroll-meter` into `wp-content/plugins`.
2. Activate **Scroll Meter**.
3. Open **Scroll Meter** in wp-admin.

```
./sandbox wp plugin activate scroll-meter
plugins/scroll-meter/tests/run
```

PHP 7.4, WordPress 6.4+, namespace `OneNight\ScrollMeter`, text domain `scroll-meter`.

## Tests

Plugin PHP tests run through `./sandbox wp eval-file`. Browser tests use Playwright against the isolated sandbox on port `8948`. phpcs uses `plugins/scroll-meter/phpcs.xml`.

Playground demo data is seed-only (`seed_playground()` from `blueprint.json`). It never runs on a normal install.
