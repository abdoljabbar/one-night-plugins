=== Promise Keeper ===
Contributors: abdoljabbar
Tags: editorial, content, reminders, dashboard, writing
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Finds forgotten “coming soon” promises in your posts and reminds you how long ago you made them.

== Description ==

Promise Keeper scans published posts and pages for phrases like “coming soon”, “next week”, “part 2 is on the way”, “stay tuned”, and their Persian cousins («به‌زودی»، «هفته‌ی بعد»، «قسمت دوم در راه است»، «منتظر باشید»).

The report is deliberately a little mean:

* “You made this promise 3 years ago.”
* The sentence, with the phrase highlighted
* A link to the post
* Mark kept, snooze for a week, or dismiss

The scan runs in batches of 12 so a large archive does not time out. The phrase list is editable. The block editor has a sidebar warning while you write; classic editor gets a meta box. A dashboard widget lists the oldest open promises.

== Installation ==

1. Copy the `promise-keeper` folder into `wp-content/plugins`.
2. Activate Promise Keeper.
3. Open **Promises** in wp-admin and run a scan.

== Changelog ==

= 1.0.0 =
* First release.
