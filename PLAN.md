# Team Status: plan

People who work in the same WordPress admin can see who is online and what they are up to. A person picks an emoji status; online and offline are detected automatically.

## Fixed decisions

| Topic | Decision |
| --- | --- |
| Folder and main file | `plugins/team-status/team-status.php` |
| Who takes part | Users with `edit_posts`. Everyone else sees nothing and gets no access. |
| Where it appears | Inside wp-admin only |
| Online | Last seen at most 180 seconds ago. Heartbeat slows to 120 seconds in a background tab, so a shorter limit would flicker. |
| Offline | Shown as 😴 `Offline`. The chosen status and note are hidden until the person returns. |
| Storage | User meta `_team_status_choice` (array: `key`, `note`, `expires`) and `_team_status_seen` (Unix time) |
| Team size | At most 50 people |
| Dependencies | None |

Statuses, in this order:

| Key | Emoji | Label |
| --- | --- | --- |
| `around` (default) | 🟢 | Around |
| `brb` | ☕ | Back soon |
| `focus` | 🔥 | Do not disturb |
| `call` | 🎧 | In a call |
| `shipping` | 🚀 | Shipping |
| `lunch` | 🍕 | Lunch |

Not in this version: front-end display, chat, notifications, history, custom emoji, settings page, network-wide multisite view.

## Files

```
plugins/team-status/
  team-status.php        header, constants, requires
  includes/status.php   statuses, reading and saving a status
  includes/presence.php last seen, online, team list, Heartbeat
  includes/rest.php     REST routes
  includes/admin.php    admin bar, dashboard widget, users column, assets
  assets/team-status.js
  assets/team-status.css
  uninstall.php
  readme.txt
```

## Phase 1: statuses

Functions in `OneNight\TeamStatus`:

- `statuses(): array` returns `key => [ 'emoji' => ..., 'label' => ... ]`.
- `set_status( int $user_id, string $key, string $note = '', int $minutes = 0 )` returns `true` or a `WP_Error`.
  - Unknown key: error code `team_status_bad_status`, data `[ 'status' => 400 ]`.
  - The note is plain text on one line, cut to 60 characters (multibyte safe).
  - `$minutes` is one of 0, 30, 60, 240. Anything else: error code `team_status_bad_minutes`, data `[ 'status' => 400 ]`. 0 means it does not expire.
- `get_status( int $user_id ): array` returns `key`, `emoji`, `label`, `note`, `expires`. A missing, damaged or expired status gives `around` with an empty note and `expires` 0.

Done when `./check 1` passes.

## Phase 2: presence

- `mark_seen( int $user_id ): void` stores the current time.
- `is_online( int $user_id ): bool`.
- `team(): array` is a list of `id`, `name`, `online` (bool), `emoji`, `label`, `note`. Online people first, then by name, ignoring case.
- An ordinary wp-admin page load by a participant calls `mark_seen()`.
- Heartbeat: when a participant sends the key `team_status`, call `mark_seen()` and answer with `team_status => [ 'team' => team() ]`. Do nothing for anyone else.
- Logging out makes the person offline immediately.

Done when `./check 2` passes.

## Phase 3: REST

Namespace `team-status/v1`. Both routes require `edit_posts`.

- `GET /team` returns `team()`.
- `POST /status` takes `status`, `note`, `minutes`, saves for the current user only, and returns `get_status()`. A user ID in the request is ignored.

Done when `./check 3` passes.

## Phase 4: interface

The tests depend on these names. WordPress may swap an emoji for an image; that is normal, leave it alone.

- Admin bar item `#wp-admin-bar-team-status`: a link with the current emoji and label. It has `aria-expanded` and opens the panel by click and by keyboard.
- Panel `#team-status-panel`, hidden until opened, closed with Escape, after which focus returns to the admin bar link:
  - a button for each status with `data-team-status="<key>"` and `aria-pressed`
  - `#team-status-note`, a labelled text input, `maxlength="60"`
  - `#team-status-minutes`, a labelled select: does not expire, 30 minutes, 1 hour, 4 hours
  - `#team-status-save`
  - `#team-status-message` with `role="status"` for saved and failed messages
- Saving goes through REST with a nonce and updates the admin bar without a reload.
- Dashboard widget `#team_status_widget`: a row for each person with `data-team-user="<id>"` and `data-online="1"` or `"0"`, showing emoji, name, label and note.
- A `team_status` column on the Users screen with emoji and label.

Done when `./check 4` passes.

## Phase 5: live and finished

- The script sends `team_status` with every Heartbeat and redraws the widget from the answer, without a reload.
- Works in RTL (use CSS logical properties), at 390px wide, and with `prefers-reduced-motion`.
- `uninstall.php` removes both meta keys for every user.

Done when `./check 5` passes.

## Phase 6: delivery

- `plugins/team-status/readme.txt` in WordPress.org format, and a root `README.md` in English. The README says plainly that this collection was vibe-coded in one night to burn leftover AI tokens, lists the plugins, and explains how to run the sandbox and the checks. No invented numbers or claims.
- `.github/workflows/check.yml`: PHP syntax on 7.4 and 8.3, plus the coding standard from `tools/`. No secrets.
- Leave the plugin active in the sandbox and give Jabbar the test list below.

Done when `./check 6` passes. Then stop and wait.

### Jabbar's test

Run `./sandbox up`. Open a normal window as `jabbar` and a private window as `maya`. The password is `vibe`.

1. Both people are online in the dashboard widget.
2. Maya picks 🔥, writes a note and saves. Jabbar sees it within about a minute without a reload, or two if his tab is in the background.
3. Maya logs out. Jabbar sees 😴.
4. `sam` (subscriber) sees no trace of the plugin.

### After he writes `push`

1. Confirm that `git log --format=%ae | sort -u` shows only the `users.noreply.github.com` address.
2. `gh repo create abdoljabbar/one-night-plugins --public --source=. --remote=origin --push`
3. Wait for the workflow result and report it with the repository link.
