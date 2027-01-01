=== Scroll Meter ===
Contributors: abdoljabbar
Tags: analytics, scroll, dashboard, privacy, fun
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 5.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Measures how far visitors scroll, in real meters, then names how many stored pings fade and which heading to rewrite.

== Description ==

Scroll Meter converts CSS pixels into centimetres using the CSS reference pixel (96 CSS pixels = 1 inch). It adds that distance up across the site, ranks the posts people actually travel through, and then makes the only reasonable comparison: your visitors versus the Eiffel Tower, Milad Tower, Everest, and a marathon.

The **Scroll Interest Index** is tongue-in-cheek. The more someone scrolls, the more “interested” they are. It is a joke with a dashboard, not a surveillance product.

The dashboard is split into Overview, Brief, Calendars, Posts, and Share tabs so the boards stay reachable without a mile of scrolling. Overview opens on one rewrite strip: how many stored pings fade, which heading sits in the drop, and what to rewrite. Week-versus-week, the next landmark, the pace forecast, quiet days, and the next badge share one pace strip. The Brief tab keeps those same three reports in one desk. Night-ride charts on Share sit on one desk. The same actions sit on the post in the editor. Site-wide totals, the leaderboard, and reading heat stay under the tabs on every screen. The optional reading companion is one page map: remaining metres, a local time estimate, heading jumps, stored mileage, the progress bar, and a boarding pass of this visit. Night-ride extras (sky, harbour, ferry) share that map or one dock. Editors can pick the next post, or name a night ride of up to eight posts so finishers follow the line. Finishing lights a star in this browser's night sky. Stamp every station and this browser makes harbour. The night ferry times remaining crossings from the writing and points this browser at the next unstamped berth. The Share tab shows a sample ticket, the ride map, a constellation of stored miles, a harbour of stored finish rates, and a ferry of stored miles. Editors see a matching drop-off silhouette on the post.

What it stores:

* A site-wide pixel total, a ping count, daily buckets, monthly buckets, hour-of-day ping counts, CSS-width viewport buckets (phone/tablet/desktop), post vs page totals, weekday buckets, skip counts, post-author totals, post-length buckets, and depth checkpoints (25/50/75/100). The dashboard category board, writing-age board, words-versus-metres scatter, silent-posts board, completion funnel, metres-per-ping stickiness board, metres-per-thousand-words density board, editorial briefing, heading desk, and lost-ping work queue are derived on the fly and never stored.
* Per-post pixel totals, ping counts, and depth buckets for the leaderboard, list table, and editor
* Optional two-lead reading experiment (`_scroll_meter_lab`): which version was shown is a coin-flip per view; only A/B totals are stored
* Optional mile notes (`_scroll_meter_notes`): four short lines at 25/50/75/100. Shown locally as the visitor crosses each depth. No extra beacon.
* Optional next stop (`_scroll_meter_next`): one published post or page. Shown on the boarding pass as a link. Editorial only.
* Optional night ride (`scroll_meter_ride`): a name, a pitch, and two to eight published posts. Shown on those pages as a station map. Finishing stamps this browser, lights a star in its night sky, lights a dock in its harbour, and updates tonight's ferry timetable. Crossing minutes come from word counts, never from a visitor. The last station is the harbour. The pass names the station. Editorial only. The Share-tab constellation, harbour, and ferry use stored miles and finish rates, never people.
* Settings flags for an optional front-end toast, a reading progress bar, an article-height note, and a post-mileage badge (all off by default)

What it does not store: visitor names, IPs (only a short HMAC for rate limits), cookies, fingerprints, or form fields. Post authors are counted because they wrote the page, not because they visited.

Administrators are never tracked. Requests that send Do Not Track or Global Privacy Control are ignored. Editors can pause the beacon on a single post or page. The REST beacon is nonce-protected and rate-limited.

== Installation ==

1. Copy the `scroll-meter` folder into `wp-content/plugins`.
2. Activate Scroll Meter.
3. Open **Scroll Meter** in wp-admin.

== Frequently Asked Questions ==

= Does this need cookies? =

No. The beacon uses a WordPress nonce printed on the page. There is no visitor identifier.

= Why are the meters “real”? =

They use the CSS reference pixel, which is defined as 1/96 of an inch. Real devices vary. The joke still works.

= Who is excluded? =

Anyone with `manage_options`, anyone whose browser sends Do Not Track or Global Privacy Control, and any post an editor paused.

= Can visitors see the toast? =

Only if an administrator turns it on. It is off by default.

= Is there a reading progress bar? =

Yes, optionally, on single posts and pages. It is local UI, off by default, and does not send an extra beacon. It draws a page map with remaining metres, a local remaining-time estimate, depth ticks, a continue button that remembers the last place in this browser only, jumps for the headings on the page, and a boarding pass of this visit with a local SVG/PNG download. Heading titles never leave the browser. Do Not Track still skips measurement, but the local map still draws.

= Can I send finishers to another post? =

Yes. The editor metabox has a next-stop list of published posts and pages. The boarding pass links there. Totals stay anonymous. The Posts tab shows which writing already points onward.

= What is a night ride? =

A named line of two to eight published posts. Visitors on those pages see the stations. Finishing stamps this browser only and lights a star in a local night sky. If a post has no next stop of its own, the pass uses the next station. The dashboard map and constellation show stored miles, never people.

= What is the night sky? =

A local lantern of pages this browser finished. It stays in `localStorage`. The visitor can open the constellation, download a poster, or forget it. The Share tab sky is stored post miles, not people.

= What is the night harbour? =

The last station of the night ride. Stamping every station in this browser lights the docks and makes harbour. The chart stays in `localStorage`. The visitor can open it, download a poster, or reset the voyage. The Share tab harbour is stored finish rates, not people.

= What is the night ferry? =

A timetable of the night ride. Each crossing is minutes from the writing (200 words a minute). This browser's stamps decide how many minutes are left and which berth is next. The visitor can open it, download a poster, or follow the next crossing. The Share tab ferry is stored miles, not people.

= Can a page say how tall it is? =

Yes, optionally. It converts the document height from CSS pixels to meters on the visitor’s machine. Off by default. No extra beacon. Do Not Track still shows it, because it is the page, not the visitor.

= Can a post show how far it has already been travelled? =

Yes, optionally. It prints the stored pixel total for that post. Off by default. No extra beacon. Do Not Track still shows it, because it is the archive, not the visitor.

= Can I skip the meter on one post? =

Yes. The editor metabox has a pause checkbox. That post sends no beacon. Distinct from Do Not Track. The local reading bar still draws if it is on.

= Is there a heading desk? =

Yes. It maps stored depth drop-offs onto H2 headings in the writing. Editors see which heading sits in the fade, on the Brief tab and in the editor. Totals and the writing, never a visitor.

= What is the rewrite queue? =

It ranks recent scrolled posts by how many stored pings fade in the steepest drop, then names the heading and the rewrite. A percent on a quiet post does not outrank a smaller drop with more pings. Totals only, never a visitor.

== Screenshots ==

1. The dark glass dashboard with distance, the interest index, landmarks, and a daily chart.

== Changelog ==

= 5.0.0 =
* Lost-ping work queue: ranks writing by how many stored pings fade (`#scroll-meter-work`). Overview glance, editor bar, CSV. Totals and the writing, never a visitor.
* Brief, desk, and work rows are cached per request. The dashboard prints that scan (`#scroll-meter-load`).
* One page map: stored mileage and leftover extras nest inside `#scroll-meter-atlas` when the map is on.
* Final wrap: overlapping rewrite glances and Brief cards share one strip and one desk. Week, landmark, forecast, quiet-day, and next-badge cards share one pace strip. Night-ride charts share one Share desk. Visitor extras stay in the map or one dock. The night ride sits across the top of the page; the page map sits under it. Mobile tabs share one row. RTL fills and screenshots refreshed.

= 4.9.0 =
* Heading desk: names the H2 where stored pings fade (`#scroll-meter-desk`). Overview glance, editor map, and CSV. Totals and the writing, never a visitor.
* Word counts and heading maps are cached per request. The visitor progress bar lives inside the page map.

= 4.8.0 =
* Editorial briefing: ranks recent scrolled posts by the steepest stored drop and names a rewrite (`#scroll-meter-brief`). Overview glance, editor metabox, and CSV. Totals only. Never a visitor.
* One scrolled-post query per request for the dashboard boards. Visitor extras share `#scroll-meter-dock` when there is no ride bar.

= 4.7.0 =
* Night ferry: a timetable of the night ride. Visitors see remaining minutes and the next unstamped crossing (`#scroll-meter-ferry`). Minutes come from word counts (200 wpm). Local SVG/PNG download. Share-tab chart of stored miles. Totals only. Never a visitor.

= 4.6.0 =
* Night harbour: the last station of the night ride is the harbour. Visitors stamp docks in this browser (`#scroll-meter-harbour`). Lighting every dock makes harbour. Local SVG/PNG download. Share-tab chart of stored finish rates. Totals only. Never a visitor.

= 4.5.0 =
* Night sky: finishing lights a star in this browser. Visitors open a constellation (`#scroll-meter-lantern`), download a local SVG/PNG, or forget the sky. Ride posts show the lantern on the HUD. The page map also logs any finished post.
* Share-tab constellation of stored ride miles. Totals only. Click a star to filter. Never a visitor.

= 4.4.0 =
* Night ride: name a line of up to eight published posts. Visitors on those pages see the stations. Finishing stamps this browser. The boarding pass names the station and uses the next ride stop when no per-post next stop is set.
* Posts tab board and Share map of stored miles on each station. Totals only. The editor metabox names the station.

= 4.3.0 =
* Boarding pass: the finish recap is a ticket of this visit, with a local SVG/PNG download. Local UI, no extra beacon, still draws with Do Not Track.
* Next stop: pick the following post in the editor. Finishers see it on the pass. The Posts tab lists the line. Editorial only.

= 4.2.0 =
* Page atlas: a visitor page map with remaining metres, a local remaining-time estimate, clickable depth stops, and a finish-line recap of this visit. Local UI, no extra beacon, still draws with Do Not Track.
* Editor drop-off atlas: a page silhouette of stored depth rates on the metabox. Totals only.

= 4.1.0 =
* Mile notes: write a short line at 25/50/75/100 in the editor. Visitors see the deepest reached line on the page. Local copy, no extra beacon, still draws with Do Not Track.

= 4.0.0 =
* Night-stage dashboard: a stronger hero with a fourteen-day sparkline, sticky tabs that stay above the cards, and polished empty states.
* Plugin GitHub page with banner, screenshots, a demo GIF, and a Playground button.

= 3.9.0 =
* Reading experiment: write two leads on a post, show one per view, compare metres. Coin-flip assignment. Totals only. Never who saw which.

= 3.8.0 =
* Per-post pause: skip the beacon on one post or page. Distinct from Do Not Track and the admin skip.

= 3.7.0 =
* Heading outline on the reading bar: jump to up to eight `h2` headings on the page. Local only. No extra beacon.

= 3.6.0 =
* Reading companion: remaining metres, depth ticks, and a local continue button on the progress bar. Nothing extra is sent to the server.

= 3.5.0 =
* Tabbed report: Overview, Calendars, Posts, and Share. Every existing card stays. Totals, the leaderboard, and reading heat stay on every tab.

= 3.4.0 =
* Density board: metres stored per thousand words on recent scrolled posts. Click a row to filter. Totals only.

= 3.3.0 =
* Stickiness board: metres stored per ping on recent scrolled posts. Click a row to filter. Totals only, never stored.

= 3.2.0 =
* Completion funnel of recent scrolled posts: how many reached each depth checkpoint. Click a rung to filter. Totals only, never stored.

= 3.1.0 =
* Silent-posts board of published writing with no stored miles. Click a row. Titles only, never stored.

= 3.0.0 =
* Words-versus-metres scatter of recent scrolled posts. Click a dot to filter the leaderboard. Totals only, never stored.

= 2.9.0 =
* Optional post-mileage badge on posts and pages. Off by default. Stored totals only, no extra beacon.

= 2.8.0 =
* Writing-age board on the dashboard. Click week / month / year / archive to filter the leaderboard. Totals only, never stored.

= 2.7.0 =
* Category board on the dashboard. Click a shelf to filter the leaderboard. Totals only, never stored.

= 2.6.0 =
* Twelve-month year strip on the dashboard. Click a month. Monthly totals outlive the thirty-day daily prune.

= 2.5.0 =
* Optional “this page is N meters tall” note on posts and pages. Off by default. Local document height, no extra beacon.

= 2.4.0 =
* Thirty-day pixel calendar on the dashboard. Click a day. Totals only.
* WordPress Playground blueprint with demo-only sample data.

= 2.3.0 =
* Animated landmark journey on the dashboard. Click a pin. Totals only — no visitors on the path.

= 2.2.0 =
* Reading heat: a four-band map of how far pings travelled on each post. Click a leaderboard row. Totals only.

= 2.1.0 =
* Shareable 1200×630 milestone postcard with the landmark journey. Download as SVG or PNG. Totals only.

= 2.0.0 =
* Optional reading progress bar on posts and pages. Off by default. Local UI only.

= 1.9.0 =
* Quiet days: how many of the last 30 site-timezone days recorded no pixels.
* Next-badge runway: remaining metres to the first unearned milestone.

= 1.8.0 =
* Night / morning / afternoon / evening mix from the existing hour buckets.
* “They actually finished” list for posts with a high ending rate.

= 1.7.0 =
* Word-count buckets: postcard / essay / novel, with how often each actually finishes.
* Days-to-landmark forecast from this week's moving days, never from people.

= 1.6.0 =
* Post-author board: bylines of writing people actually scrolled, never visitor identity.
* Quiet refusals: counts of DNT, GPC, admin, and empty pings.

= 1.5.0 =
* Weekday heatmap in the site timezone (pixels and pings, never people).
* “Started, rarely finished” list for posts with a low ending rate.

= 1.4.0 =
* Posts vs pages split, a consecutive-day streak, the busiest day, and bounce vs ending counts.

= 1.3.0 =
* Viewport buckets from CSS innerWidth only (phone / tablet / desktop), never a user-agent.
* Remaining distance to the next landmark.

= 1.2.0 =
* This week versus last week, and a 24-hour chart of when people scroll.
* CSV export of daily totals and the leaderboard.
* Admin-bar shortcut with the site-wide distance.

= 1.1.0 =
* Depth histogram: how many pings reached 25%, 50%, 75%, and the ending (98%).
* Scroll column on Posts and Pages, sortable by distance.
* Editor metabox with metres and finish rates.

= 1.0.0 =
* First release: beacon, dashboard, landmarks, badges, optional toast.
