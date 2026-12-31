=== Team Status ===
Contributors: abdoljabbar
Tags: admin, status, team, presence
Requires at least: 6.4
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See who is online in wp-admin and what they are up to. Pick an emoji status; online and offline are detected automatically.

== Description ==

People who work in the same WordPress admin can see who is online and pick a short status. Online and offline are detected from last seen, not from a manual toggle.

Only users with the `edit_posts` capability take part. Everyone else sees nothing and gets no access. The plugin appears in wp-admin only: an admin bar control, a dashboard widget, and a column on the Users screen.

Statuses, in this order:

* Around
* Back soon
* Do not disturb
* In a call
* Shipping
* Lunch

A person can add a one-line note (up to 60 characters) and an optional expiry of 30 minutes, 1 hour, or 4 hours. Offline people are shown as Offline; their chosen status and note stay hidden until they return.

Someone is online when they were last seen at most 180 seconds ago. Heartbeat in a background tab slows down, so a shorter window would flicker. Logging out makes the person offline immediately.

This version does not include a front-end display, chat, notifications, history, custom emoji, a settings page, or a network-wide multisite view.

== Installation ==

1. Copy the `team-status` folder into `wp-content/plugins`.
2. Activate Team Status from the Plugins screen.
3. Open the dashboard as a user who can edit posts. The team widget and the admin bar control should appear.

== Frequently Asked Questions ==

= Who can see the team? =

Users with `edit_posts`. Subscribers and anyone else without that capability see no admin bar item, no widget, no script, and no REST access.

= Where is the data stored? =

Two user meta keys: `_team_status_choice` (status, note, expiry) and `_team_status_seen` (last seen time). Deleting the plugin removes both.

= How many people can be listed? =

At most 50 users with `edit_posts`.

== Changelog ==

= 1.0.0 =
* First release.
