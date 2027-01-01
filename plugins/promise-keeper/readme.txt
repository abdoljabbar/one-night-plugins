=== Promise Keeper ===
Contributors: abdoljabbar
Tags: editorial, content, reminders, dashboard, writing
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 5.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Finds forgotten “coming soon” promises in your posts and reminds you how long ago you made them.

== Description ==

Promise Keeper scans published posts and pages for phrases like “coming soon”, “next week”, “part 2 is on the way”, “stay tuned”, and their Persian cousins («به‌زودی»، «هفته‌ی بعد»، «قسمت دوم در راه است»، «منتظر باشید»).

The report is deliberately a little mean:

* “You made this promise 3 years ago.”
* The sentence, with the phrase highlighted
* A link to the post
* Mark kept, snooze for a day / week / month or until a picked day, or dismiss

The report is split into Overview, Calendars, People, and Share tabs so the boards stay reachable without a mile of scrolling. The promise list, search, and filters stay under the tabs on every screen.

The scan runs in batches of 12 so a large archive does not time out. Saving a post rescans that post. The phrase list is editable. The block editor has a sidebar warning while you write; classic editor gets a meta box. A dashboard widget lists the oldest open promises. Search the report, filter by age, author, post vs page, or favourite phrase, snooze for a day, a week, or a month, browse kept and dismissed archives, reopen a closed one, keep or dismiss several at once, export CSV, see an open-promise count on Posts and Pages, and jump from the admin bar into the ancient filter. The hall of shame names the oldest open promise. An author scoreboard ranks who still owes, and repeat-offender posts show more than one open promise. Filter open promises by publication year or month. A waking list names snoozes that ring in the next seven days. A thirty-day wake calendar shows when those alarms ring; click a day to filter the snoozed archive. A thirty-day kept calendar shows when you actually kept them; click a day to filter the kept archive. A category board groups open promises by public post topic; click a bar to filter. Titles only, never the sentence. The archive also lists snoozed promises and when they wake. Write a follow-up draft from a promise; publishing that draft marks the promise kept. Unpublished follow-up drafts sit on a waiting board; click a row to filter. Titles only, never the sentence. A scatter map plots words against overdue days; click a dot to filter. Titles only, never the sentence. A lag board groups kept promises by how long they sat after publication; click a bar to filter. Titles only, never the sentence. A keep-speed board ranks bylines by average days from writing to kept; click a bar to filter. Titles only, never the sentence. Hand a promise to an editor who is supposed to keep it; click a name to filter. Titles only, never the sentence. Schedule a follow-up for a morning on the next thirty days; click a square to filter. The original promise stays open until that follow-up publishes. Titles only, never the sentence. Keep a promise in public: write what shipped, preview the stamp, save it on the post, undo to reopen. Never quotes the original sentence. Point an open promise at a published post that already kept it; preview, save, undo. Titles only, never the sentence. Retire the promise sentence: write the kept wording, preview it as text, replace it in the post, undo to restore. Never quotes the original sentence. Link the answer: replace the leftover teaser with a link to the post that kept it; preview titles only, undo to restore. Never quotes the original sentence. A month timeline shows when the open promises were made. Editorial reminders on the Dashboard and Posts list name the oldest promises you can still edit; postpone them until tomorrow. This week shows a seven-day kept strip, recent editorial actions, and promises that turned a year old. An optional notice on the front of a post can say a promise was kept — off by default, and it never quotes the original sentence. A second optional notice can say a post still owes open promises — also off by default, counts and age only, never the sentence. A debt clock totals the overdue days and a kept ratio; click an age bar to filter the list. A shareable postcard of those totals downloads as SVG or PNG and never quotes the original sentence. A public hall at `?pk_hall=1` lists kept titles for visitors. Titles only, never the sentence. The People tab has a private newsroom: a huddle at `?pk_brief=1` for the speaking order of open titles, and a morning edition at `?pk_press=1` with a front-page lead, still-open columns, and a late-city strip of kept titles. Titles only, never the sentence. Guests cannot read either page.

== Installation ==

1. Copy the `promise-keeper` folder into `wp-content/plugins`.
2. Activate Promise Keeper.
3. Open **Promises** in wp-admin and run a scan.

== Changelog ==

= 5.0.0 =
* Newsroom: huddle and morning edition sit together on the People tab. First-run steps on the ledger. Same private pages, preview, and undo. Titles only, never the sentence.

= 4.7.0 =
* Morning edition: pick a front-page title, preview a private newspaper of that lead plus still-open columns and kept late-city titles, go to press, undo. Titles only, never the sentence. Guests cannot read it.

= 4.6.0 =
* Editorial huddle: pick open titles into a speaking order, preview the sheet, save a private one-page brief. Undo restores the previous order. Titles only, never the sentence. Guests cannot read it.

= 4.5.0 =
* Public hall of kept promises: a standalone front page of kept titles, linked from the Share tab. Titles only, never the sentence. Guests may read it.

= 4.4.0 =
* Editorial kanban: open, snoozed, and kept lanes. Preview a move, then keep, snooze, or reopen. Undo restores the previous status. Titles only, never the sentence.

= 4.3.0 =
* Link the answer: pick an open promise and a published post, preview titles only, replace the teaser with a link, undo to restore. Never quotes the original sentence.

= 4.2.0 =
* Retire the sentence: write the kept wording, preview it as text, replace the promise in the post, undo to restore. Never quotes the original sentence.

= 4.1.0 =
* Point to the answer: pick an open promise and a published post you can edit, preview the pointer, mark kept, undo to reopen. Titles only, never the sentence.

= 4.0.0 =
* Ledger dashboard: a debt-clock hero above the tabs, opaque sticky navigation, polished empty frames, reduced-motion, and a plugin GitHub page.

= 3.8.0 =
* Keep in public: write what shipped, preview the stamp, save it on the post, undo to reopen. Never quotes the original sentence.

= 3.7.0 =
* Schedule a follow-up for a morning on the next thirty days. Distinct from snooze. Click a square to filter. Titles only, never the sentence.

= 3.6.0 =
* Assign an editor who is supposed to keep a promise. Distinct from the byline. Click a name to filter. Titles only, never the sentence.

= 3.5.0 =
* Snooze until a picked calendar day. The 1 / 7 / 30 day shortcuts stay. Never quotes the sentence.

= 3.4.0 =
* Tabbed report: Overview, Calendars, People, and Share. Every existing card stays. The list and filters stay on every tab.

= 3.3.0 =
* Author keep-speed board: average days from writing to kept, by byline. Click a bar to filter. Titles only, never the sentence.

= 3.2.0 =
* Time-to-keep lag board: how long kept promises sat after publication. Click a bar to filter. Titles only, never the sentence.

= 3.1.0 =
* Optional public owed notice on posts and pages that still have open promises. Off by default. Counts and age only, never the sentence.

= 3.0.0 =
* Words-versus-overdue scatter of open promises. Click a dot to filter. Titles only, never the sentence.

= 2.9.0 =
* Waiting follow-up drafts. Click a row to filter the original promise. Titles only, never the sentence.

= 2.8.0 =
* Category board of open promises. Click a bar to filter. Titles only, never the sentence.

= 2.7.0 =
* Thirty-day kept calendar. Click a day to filter the kept archive. Titles only, never the sentence.

= 2.6.0 =
* Thirty-day snooze wake calendar. Click a day to filter the snoozed archive. Titles only, never the sentence.

= 2.5.0 =
* Shareable postcard of overdue days and the kept ratio. Totals only, never the sentence. Download SVG or PNG.

= 2.4.0 =
* Debt clock: total days of open promises, a kept ratio, and an age pyramid that filters the list.
* WordPress Playground blueprint with demo-only sample data.

= 2.3.0 =
* Optional public kept notice on posts and pages. Off by default. Counts only, never the sentence.

= 2.2.0 =
* This week: seven-day kept strip, recent keep/dismiss/snooze, and promises that turned a year old. Click a day to filter kept.

= 2.1.0 =
* Editorial reminders on the Dashboard and Posts list. Postpone until tomorrow. A pile on the report lists the same posts.

= 2.0.0 =
* Visual timeline of open promises by publication month. Click a bar to filter.

= 1.9.0 =
* Write a follow-up draft from a promise. Publishing it marks that promise kept.

= 1.8.0 =
* Month chips filter the open list, with a pk_month deep link.
* Snoozed archive with a wake date, plus a Snoozed status chip.

= 1.7.0 =
* Year chips filter the open list, with a pk_year deep link.
* Waking-this-week list for snoozes that ring in the next seven days.

= 1.6.0 =
* Author scoreboard of open promises (bylines, not visitors).
* Repeat-offender list for posts that promised more than once.

= 1.5.0 =
* Hall of shame for the oldest open promise.
* Filter posts vs pages.
* Admin bar ancient count opens the ancient filter.

= 1.4.0 =
* Phrase-frequency chips filter the open list.
* Admin bar shows how many open promises are older than a year.

= 1.3.0 =
* Reopen a kept or dismissed promise.
* Keep or dismiss several open promises at once.

= 1.2.0 =
* Search the report by title or sentence.
* Snooze for 1 day, 1 week, or 1 month.
* Kept and dismissed archive, plus a phrase-frequency list.

= 1.1.0 =
* Age buckets and author filter on the report.
* CSV export of open promises.
* Promises column on Posts and Pages.
* Rescan a post when it is saved.

= 1.0.0 =
* First release.
