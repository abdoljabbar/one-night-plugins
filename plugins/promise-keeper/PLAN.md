# Promise Keeper: plan

Finds forgotten “coming soon” promises in posts and pages, then jokes about how old they are.

## Fixed decisions

| Topic | Decision |
| --- | --- |
| Folder | `plugins/promise-keeper/promise-keeper.php` |
| Namespace / text domain | `OneNight\PromiseKeeper` / `promise-keeper` |
| Who | `edit_posts` sees the report. `manage_options` edits the phrase list. Actions need `edit_post`. |
| Scan | Batches of 12 published posts and pages, by ID, no custom table |
| Storage | Option `promise_keeper_phrases`, option `promise_keeper_index`, option `promise_keeper_settings`, post meta `_promise_keeper_state`, post meta `_promise_keeper_follow`, post meta `_promise_keeper_fulfil`, post meta `_promise_keeper_point`, post meta `_promise_keeper_retire`, post meta `_promise_keeper_link`, user meta `_promise_keeper_remind`, user meta `_promise_keeper_board` for the last kanban move, user meta `_promise_keeper_brief` for the private editorial huddle, user meta `_promise_keeper_press` for the private morning edition |
| Actions | kept / dismiss / snooze (1, 7, or 30 days, or a picked calendar day) |
| Editor | Block editor sidebar + classic meta box |
| Extra | Age buckets, author filter, CSV export, Posts/Pages column, rescan on `save_post`, search, snooze 1/7/30 days or until a picked day, kept/dismissed/snoozed archive, phrase frequency chips, reopen, bulk keep/dismiss, admin-bar ancient count, post vs page chips, hall of shame, query-arg filters, author scoreboard, repeat-offender posts, year chips, month chips, waking-snooze list, follow-up drafts that keep on publish, waiting follow-up drafts board, visual month timeline, editorial reminders, this-week kept strip, optional public kept notice, optional public owed notice, debt clock, shareable totals postcard, thirty-day snooze wake calendar, thirty-day kept calendar, category board of open promises, words-versus-overdue scatter of open promises, time-to-keep lag board, author keep-speed board, tabbed report (overview / calendars / people / share), assign an editor, schedule a follow-up on a thirty-day editorial calendar, keep a promise in public with a preview stamp and undo, point an open promise at a published answer post with preview and undo, retire the promise sentence in the post with preview and undo, replace the promise with a link to a published answer with preview and undo, editorial kanban of open / snoozed / kept with preview and undo, public hall of kept titles (`?pk_hall=1` / `/kept-promises/`), private newsroom on the People tab combining the editorial huddle (`?pk_brief=1`) and morning edition (`?pk_press=1`) with preview and undo |
| Dependencies | None |

Default phrases include English and Persian: coming soon, next week, part 2 is on the way, stay tuned, به‌زودی, هفته‌ی بعد, قسمت دوم در راه است, منتظر باشید.

## Phases

1. Phrases, scan, index, actions.
2. Admin report, widget, editor sidebar.
3. readme, tests, screenshot.
4. Age buckets, author filter, CSV, Posts/Pages column, rescan on save.
5. Search, snooze 1/7/30 days, kept/dismissed archive, phrase frequency.
6. Reopen from the archive, and bulk keep/dismiss on the open list.
7. Phrase-frequency chips filter the report; the admin bar shows the ancient count.
8. Post vs page chips, hall of shame, and `pk_age` deep links from the admin bar.
9. Author scoreboard of open promises, and posts that promised more than once.
10. Year chips on the report, and snoozes that wake within a week.
11. Month chips on the report, and a snoozed archive with a wake date.
12. Write a follow-up draft from a promise; publishing it marks that promise kept.
13. Visual timeline of open promises by publication month; bars reuse the month filter.
14. Editorial reminders: dashboard/Posts nag of the oldest open promises you can edit, postpone until tomorrow, plus a pile on the report.
15. This week: seven-day kept strip, recent keep/dismiss/snooze, and promises that turned a year old.
16. Optional public kept notice on the post or page. Off by default. Counts only, never the sentence.
17. Debt clock: total overdue days, kept ratio, age pyramid that filters the list. Playground blueprint plus demo-only sample data.
18. Shareable postcard of the same totals as SVG/PNG. Site-wide numbers only, never the sentence.
19. Thirty-day snooze wake calendar. Click a day to filter the snoozed archive. Titles only. Never the sentence.
20. Thirty-day kept calendar of recent keep actions (site timezone, click a day). Reuses the this-week acted filter. Titles only. Never the sentence.
21. Category board of open promises. Public post categories, derived, never stored. Click a bar to filter. Titles only. Never the sentence.
22. Waiting follow-up drafts: unpublished answers still sitting in the library. Click a row to filter. Titles only. Never the sentence.
23. Words-versus-overdue scatter of open promises. Click a dot to filter. Titles only. Never the sentence. Never stored.
24. Optional public owed notice on the post or page. Off by default. Counts and age only, never the sentence.
25. Time-to-keep lag board: how long kept promises sat after publication. Click a bar to filter. Titles only. Never the sentence. Never stored.
26. Author keep-speed board: average days from writing to kept, by byline. Click a bar to filter. Titles only. Never the sentence. Never stored.
27. Tab the crowded report: Overview, Calendars, People, Share. Every existing card stays. The list and filters stay on every tab.
28. Snooze until a picked calendar day (site timezone). Still 1/7/30 days when the date is empty. Never quotes the sentence.
29. Assign an editor who is supposed to keep a promise. Distinct from the byline. Click a name to filter. Titles only. Never quotes the sentence.
30. Schedule a follow-up for a morning on the next thirty days. Distinct from snooze. The original promise stays open until that follow-up publishes. Click a square to filter. Titles only. Never quotes the sentence.
31. Keep in public: write what shipped, dry-run preview, stamp the post, mark kept. Undo removes the stamp and reopens. Never quotes the original sentence.
32. Ledger dashboard: a stronger debt-clock hero, sticky tabs that do not cover cards, polished empty states, reduced-motion, and a plugin GitHub page at `README.md`.
33. Point to the answer: pick an open promise and a published post you can edit, dry-run preview, mark kept by pointing at that post, undo restores the open promise. Titles only. Never quotes the sentence.
34. Retire the sentence: write the kept wording, dry-run preview as text, replace the promise in the post, mark kept, undo restores the previous content. Never quotes the original sentence.
35. Link the answer: pick an open promise and a published post you can edit, dry-run preview as titles, replace the promise with a link to that post, mark kept, undo restores the previous content. Never quotes the original sentence.
36. Editorial kanban: open, snoozed, and kept lanes. Click or drop a title onto a lane, dry-run preview, move it, undo restores the previous status. Titles only. Never quotes the sentence.
37. Public hall of kept promises: a standalone front page of kept titles (newest first), linked from the Share tab. Titles only. Never quotes the sentence. Guests may read it.
38. Editorial huddle: pick open titles into a speaking order, dry-run preview, save a private one-page brief (`?pk_brief=1`), undo restores the previous order. Titles only. Never quotes the sentence. Guests cannot read it.
39. Morning edition: pick a front-page open title, dry-run a newspaper of that lead plus still-open columns and a late-city strip of kept titles, save a private page (`?pk_press=1`), undo restores the previous edition. Titles only. Never quotes the sentence. Guests cannot read it.
40. Newsroom 5.0: put the huddle and morning edition on one People-tab desk (`#pk-newsroom`), keep both private pages, and add first-run steps on the ledger. No new report. Titles only. Never quotes the sentence.
