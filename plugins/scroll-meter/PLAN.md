# Scroll Meter: plan

Playfully measures how far visitors scroll, in real physical units, and jokes that more scrolling means more “interest”.

## Fixed decisions

| Topic | Decision |
| --- | --- |
| Folder and main file | `plugins/scroll-meter/scroll-meter.php` |
| Namespace / text domain | `OneNight\ScrollMeter` / `scroll-meter` |
| Who is tracked | Front-end visitors. Administrators (`manage_options`) are never tracked. Do Not Track and Global Privacy Control skip tracking. Editors can pause the beacon on a single post or page. A reading experiment assigns version A or B per view with `wp_rand` — no cookie, no IP, no visitor identity. Mile notes, the page map, remaining-time estimate, the finish recap, the boarding pass, night-ride stamps, the night-sky lantern, the night harbour, and the night ferry are local copy on the page, not tracking. The next stop and the night ride are editorial permalinks, never a visitor. Crossing times on the ferry come from word counts, never from a person. The heading desk maps stored depth rates onto `h2` landmarks in the writing. The work queue names how many stored pings fade in that drop. |
| Who sees the dashboard | Users with `edit_posts`. Settings (toast, reading progress, article height, post mileage) require `manage_options`. |
| Where it appears | Front-end beacon (REST). wp-admin page **Scroll Meter**. Dashboard widget. Posts/Pages column. Editor metabox (including a per-post pause, a two-lead reading experiment, mile notes at 25/50/75/100, a next-stop picker, a night-ride station note, a night-sky note, a night-harbour note, a night-ferry crossing time, a drop-off atlas of stored depth rates, an editorial rewrite (`#scroll-meter-brief-box`), a heading desk (`#scroll-meter-desk-box`), and a lost-ping queue (`#scroll-meter-work-box`)). Optional toast, reading progress with a page map, remaining-time estimate, a boarding-pass finish recap with a next-stop link, a night-ride station map, a night-sky lantern of this browser's finishes, a night-harbour compass of ride stamps, a night-ferry timetable of remaining minutes, article-height note, and post-mileage badge, all off by default except the ride HUD, lantern, harbour, and ferry on ride posts. The reading progress bar lives inside `#scroll-meter-atlas`. Stored mileage nests in that map when both extras are on. Ride extras share the ride bar; without a ride they sit in the map extras, or in `#scroll-meter-dock` when there is no map. Shareable SVG/PNG postcard of site-wide totals. Sample boarding pass, night-ride map, night-sky constellation, night-harbour chart, and night-ferry timetable on the Share tab. Per-post reading heat from depth checkpoints. Animated landmark journey on the dashboard. Thirty-day pixel calendar. Twelve-month year strip. Category board derived from public post terms. Writing-age board derived from `post_date`. Words-versus-metres scatter of recent scrolled posts. Silent-posts board of published writing with no stored miles. Completion funnel of how many travelled posts reached each depth checkpoint. Stickiness board of metres stored per ping. Density board of metres stored per thousand words. Next-stop line of posts that point at another published piece. Named night ride of up to eight published posts. Night sky of stored ride miles. Night harbour of stored finish rates on those stations. Night ferry of word-count minutes and stored miles on those stations. Editorial briefing (`#scroll-meter-brief`) ranking posts by drop-off with a rewrite, a site-wide cold stretch (`#scroll-meter-brief-mix`), and an Overview glance. Heading desk (`#scroll-meter-desk`) naming the `h2` where stored pings fade, with an Overview glance and metabox map. Lost-ping work queue (`#scroll-meter-work`) ranking posts by how many stored pings fade, with a heading, a rewrite, an Overview glance, a metabox bar, and CSV. Dashboard load line (`#scroll-meter-load`) of one post scan. Tabbed report (overview / brief / calendars / posts / share). Heading outline on the reading companion. Reading experiment comparing two leads without visitor identity. Night-stage hero with a fourteen-day sparkline. Plugin GitHub page at `plugins/scroll-meter/README.md`. WordPress Playground blueprint with demo-only sample data. |
| Units | CSS reference pixel = 1/96 inch; 1 inch = 2.54 cm. No device probing. |
| Storage | Option `scroll_meter_state` (totals, daily buckets, monthly buckets, hour-of-day pings, CSS-width viewport buckets, post/page kinds, weekday buckets, skip counts, post-author totals, post-length buckets, interest running average, depth checkpoints). Option `scroll_meter_settings`. Option `scroll_meter_ride` (name, pitch, ordered published post IDs). Post meta `_scroll_meter_px`, `_scroll_meter_hits`, `_scroll_meter_depth`, `_scroll_meter_off`, `_scroll_meter_lab` (two leads plus per-arm totals), `_scroll_meter_notes` (four depth lines, no visitor), `_scroll_meter_next` (one published post or page ID). Dayparts are folded from hours, never stored separately. Category totals, writing-age buckets, the words-versus-metres scatter, the silent-posts board, the completion funnel, the metres-per-ping stickiness board, the metres-per-thousand-words density board, the next-stop line, the night-ride board, the night-sky constellation, the night-harbour chart, the night-ferry timetable, the editorial briefing, the heading desk, and the lost-ping work queue are derived on the dashboard, never stored as boards. Crossing minutes are folded from word counts at 200 words per minute, never stored. Heading landmarks are parsed from the writing once per request. Brief, desk, and work rows are cached per request. The post-mileage badge reads existing post meta. The boarding pass, ride stamps, night-sky lantern, night harbour, and night ferry are drawn locally from this visit and this browser. One scrolled-post query is reused per request for the boards. No custom table, no cookies, no visitor identity. |
| Beacon | `POST /scroll-meter/v1/beacon` with a plugin nonce. Rate-limited. Caps pixels per request. |
| Toast | Off by default. Session distance only, drawn with `textContent`. |
| Reading progress | Off by default. Singular posts/pages only. One page map (`#scroll-meter-atlas`) with the progress bar inside it, clickable depth stops, remaining metres, a local remaining-time estimate, a continue button, jumps for up to eight `h2` headings, and a boarding-pass recap (`#scroll-meter-done`, `#scroll-meter-ticket`) with this visit’s metres, a local SVG/PNG download, and an optional next-stop link (`#scroll-meter-next-stop`). The last place is stored in `localStorage` on this browser only. Headings never leave the browser. No extra beacon. |
| Night ride | Named line of two to eight published posts or pages (`scroll_meter_ride`). Visitors on a station see `#scroll-meter-ride`. Finishing stamps this browser (`localStorage`). The pass names the station and uses the next ride stop when no per-post next stop is set. Dashboard board and Share map use stored post miles. Never a visitor. |
| Night sky | Local lantern (`#scroll-meter-lantern`) of finishes in this browser (`localStorage` key `scroll-meter-lantern`, capped). On ride posts it is part of the HUD; with the page map it also logs any finished post. Export is a local SVG/PNG of this browser's constellation. Share-tab sky (`#scroll-meter-sky-svg`) uses stored ride miles, never people. |
| Night harbour | Last station of the night ride. Visitors on a station see `#scroll-meter-harbour`. Stamping every ride post in this browser lights the docks and “makes harbour”. The panel is a harbour chart with a local SVG/PNG download. Share-tab harbour (`#scroll-meter-harbour-svg`) uses stored finish rates, never people. Local UI, no extra beacon, still draws with Do Not Track on ride posts. Never a visitor. |
| Night ferry | Timetable of the night ride. Visitors on a station see `#scroll-meter-ferry`. Each crossing is minutes from the writing (200 words per minute). This browser’s stamps decide remaining minutes and the next unstamped berth (`#scroll-meter-ferry-next`). Local SVG/PNG download. Share-tab ferry (`#scroll-meter-ferry-svg`) uses stored miles and those minutes, never people. Local UI, no extra beacon, still draws with Do Not Track on ride posts. Never a visitor. |
| Article height | Off by default. Singular posts/pages only. Local document height in CSS meters, no extra beacon. Still draws with Do Not Track because it measures the page, not the visitor. |
| Post mileage | Off by default. Singular posts/pages only. PHP aside of stored `_scroll_meter_px` totals, no extra beacon, no extra script. Still draws with Do Not Track because it is the archive, not the visitor. |
| Heading desk | Derived from stored depth rates and `h2` landmarks in the writing (`#scroll-meter-desk`). Names the heading in the fade. Overview glance, metabox map, CSV. Word counts and heading maps are cached per request. Totals and the writing, never a visitor. |
| Work queue | Derived from the briefing and the heading desk (`#scroll-meter-work`). Ranks posts by how many stored pings fade (`hits × drop%`). Overview glance, metabox bar, CSV, widget. Brief, desk, and work rows are cached per request. Totals and the writing, never a visitor. |
| Dependencies | None |

Not in this version: session replay, visitor identity, geolocation, external analytics, WooCommerce funnels. Reading heat uses the four depth checkpoints, never a map of people.

## Files

```
plugins/scroll-meter/
  scroll-meter.php
  includes/units.php
  includes/store.php
  includes/rest.php
  includes/front.php
  includes/admin.php
  assets/scroll-meter.js
  assets/scroll-meter.css
  assets/admin.js
  assets/admin.css
  uninstall.php
  readme.txt
  README.md
  blueprint.json
  docs/
```

## Phases

1. Units, landmarks, Scroll Interest Index.
2. Store: record pixels, daily buckets, per-post totals, settings.
3. REST beacon, nonce, rate limit, DNT, admin skip.
4. Front-end tracker and optional toast.
5. Admin page, widget, chart, leaderboard, badges.
6. readme.txt, tests, screenshots.
7. Depth histogram (25/50/75/100, ending at 98%), Posts/Pages column, editor metabox.
8. Week-over-week comparison, hour-of-day chart, CSV export, admin-bar total.
9. CSS innerWidth viewport buckets (phone/tablet/desktop, no UA) and remaining distance to the next landmark.
10. Post vs page split, consecutive-day streak, busiest day, bounce vs ending mix.
11. Weekday heatmap (site timezone, no people) and posts started but rarely finished.
12. Post-author board (bylines, not visitors) and quiet-refusal counts for DNT/GPC/admin.
13. Post-length buckets (word count of the writing) and days-to-landmark at this week's pace.
14. Daypart mix from the hour buckets, and posts that actually finish.
15. Quiet days in the last thirty, and the next unearned badge.
16. Optional visitor reading progress bar on singular posts and pages (off by default, local UI, no extra beacon).
17. Shareable 1200×630 milestone postcard: SVG on the dashboard, SVG/PNG download, landmark journey on the card. Totals only.
18. Interactive per-post reading heat: four checkpoint bands on the leaderboard, a detail card, click to switch. Totals only.
19. Animated landmark journey on the dashboard: a winding SVG path, pins, a traveler, click a stop for the joke. Totals only.
20. Thirty-day pixel calendar on the dashboard (site timezone, click a day). Playground blueprint plus demo-only sample data in the plugin folder.
21. Optional article-height note on singular posts and pages (off by default, local document height, no extra beacon).
22. Twelve-month year strip on the dashboard (site timezone, click a month). Monthly buckets outlive the thirty-day daily prune.
23. Category board: last forty scrolled posts, public categories only, click to filter the leaderboard. Totals only. Never stored.
24. Writing-age board: last forty scrolled posts and pages, bucketed by `post_date` (week / month / year / older). Click to filter the leaderboard. Totals only. Never stored.
25. Optional post-mileage badge on singular posts and pages (off by default). Stored totals only, no extra beacon.
26. Words-versus-metres scatter of the last forty scrolled posts. Click a dot to filter the leaderboard. Totals only. Never stored.
27. Silent-posts board: last forty published posts and pages with no stored miles. Click a row. Titles only. Never stored.
28. Completion funnel of the last forty scrolled posts: how many reached 25/50/75/100. Click a rung to filter. Totals only. Never stored.
29. Stickiness board: metres stored per ping on the last forty scrolled posts. Click a row to filter. Totals only. Never stored.
30. Density board: metres stored per thousand words on the last forty scrolled posts. Click a row to filter. Totals only. Never stored.
31. Tab the crowded report: Overview, Calendars, Posts, Share. Every existing card stays. The totals, leaderboard, and reading heat stay on every tab.
32. Reading companion: remaining metres, depth ticks, and a local continue button on the progress bar. `localStorage` only. No extra beacon.
33. Heading outline on the reading companion: up to eight `h2` jumps, local only, no extra beacon.
34. Per-post pause: editors can skip the beacon on one post or page. Distinct from DNT and the admin skip. Local UI still draws if those settings are on.
35. Reading experiment: two leads on one post, one shown per view (`wp_rand`). Beacon stores arm totals only. Dashboard compares A vs B. Never a visitor.
36. Night-stage dashboard: a stronger hero with a fourteen-day sparkline, sticky tabs that do not cover cards, polished empty states, reduced-motion, and a plugin GitHub page at `README.md`.
37. Mile notes: four short lines at 25/50/75/100 on the editor metabox. The front shows the deepest reached line with `textContent`. Local UI, no extra beacon, still draws with Do Not Track. Never stores a visitor.
38. Page atlas: a visitor page map with remaining-time estimate and a finish-line recap, plus a matching drop-off silhouette in the editor metabox from stored depth rates. Local UI, no extra beacon, still draws with Do Not Track.
39. Boarding pass and next stop: the finish recap is a ticket of this visit (local SVG/PNG, `textContent`, no extra beacon). Editors pick the next published post or page (`_scroll_meter_next`). The pass links there. The Posts tab lists the line. Sample ticket on Share. Still draws with Do Not Track.
40. Night ride: administrators name a line of up to eight published posts. Visitors on those pages see a station map (`#scroll-meter-ride`). Finishing stamps this browser. The boarding pass names the station and falls back to the next ride stop. Posts tab board and Share map use stored miles. Metabox names the station. Never a visitor.
41. Night sky: finishing lights a star in this browser (`#scroll-meter-lantern`). The panel is a constellation with a local SVG/PNG download. Share-tab sky uses stored ride miles. Local UI, no extra beacon, still draws with Do Not Track when the page map is on. Never a visitor.
42. Night harbour: the last station of the night ride is the harbour. Visitors stamp docks in this browser (`#scroll-meter-harbour`). Lighting every dock makes harbour. Share-tab chart uses stored finish rates. Local UI, no extra beacon, still draws with Do Not Track on ride posts. Never a visitor.
43. Night ferry: a timetable of the night ride. Visitors see remaining minutes and the next unstamped crossing (`#scroll-meter-ferry`). Minutes come from word counts. Share-tab chart uses stored miles. Local UI, no extra beacon, still draws with Do Not Track on ride posts. Never a visitor.
44. Editorial briefing: rank recent scrolled posts by the steepest stored drop, name a rewrite (`#scroll-meter-brief`), show the site-wide cold stretch (`#scroll-meter-brief-mix`), glance on Overview, repeat the action in the metabox, and export it in CSV. Reuse one scrolled-post query per request. Visitor extras share `#scroll-meter-dock` when there is no ride bar. Totals only. Never a visitor.
45. Heading desk: map the steepest stored drop onto `h2` landmarks in the writing (`#scroll-meter-desk`), glance on Overview, map in the metabox (`#scroll-meter-desk-box`), export in CSV. Cache word counts and heading maps per request. Nest the visitor progress bar inside `#scroll-meter-atlas`. Totals and the writing, never a visitor.
46. Lost-ping work queue: rank recent scrolled posts by how many stored pings fade (`#scroll-meter-work`), name the heading and the rewrite, glance on Overview, bar in the metabox (`#scroll-meter-work-box`), export in CSV. Cache brief, desk, and work rows per request. Measure the dashboard scan (`#scroll-meter-load`). Nest stored mileage and leftover extras inside `#scroll-meter-atlas` so the reader keeps one companion. Totals and the writing, never a visitor.
47. Final wrap of 5.0.0: no new features. Group the overlapping rewrite glances and Brief cards into one strip and one desk, group week/landmark/forecast/quiet/next-badge cards into one pace strip, group Share night charts into one desk, keep every existing id, nest remaining visitor extras in the page map or one dock, fix mobile tab wrap and RTL fills, and refresh screenshots plus `demo.gif` once.

Done when `plugins/scroll-meter/tests/run` passes and `/home/user/myapp/onp-runner/verify` is green.
