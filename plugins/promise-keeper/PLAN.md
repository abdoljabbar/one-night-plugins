# Promise Keeper: plan

Finds forgotten “coming soon” promises in posts and pages, then jokes about how old they are.

## Fixed decisions

| Topic | Decision |
| --- | --- |
| Folder | `plugins/promise-keeper/promise-keeper.php` |
| Namespace / text domain | `OneNight\PromiseKeeper` / `promise-keeper` |
| Who | `edit_posts` sees the report. `manage_options` edits the phrase list. Actions need `edit_post`. |
| Scan | Batches of 12 published posts and pages, by ID, no custom table |
| Storage | Option `promise_keeper_phrases`, option `promise_keeper_index`, post meta `_promise_keeper_state` |
| Actions | kept / dismiss / snooze (7 days) |
| Editor | Block editor sidebar + classic meta box |
| Dependencies | None |

Default phrases include English and Persian: coming soon, next week, part 2 is on the way, stay tuned, به‌زودی, هفته‌ی بعد, قسمت دوم در راه است, منتظر باشید.
