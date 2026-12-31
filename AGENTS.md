# Contract for the worker

You implement. The architecture is already decided. Read this file and `PLAN.md` fully before writing anything.

## You may create or change only

- `plugins/team-status/**`
- `README.md`
- `.github/workflows/check.yml`

Everything else is locked: `AGENTS.md`, `PLAN.md`, `check`, `sandbox`, `acceptance/`, `tools/`, `.gitignore`. `./check` compares them with the git tag `contract` and fails if they changed. Never move that tag.

## Work loop

1. Take the next unfinished phase in `PLAN.md`. One phase at a time, in order.
2. Implement only what that phase lists.
3. Run `./check <phase>`. It also reruns every earlier phase.
4. If it fails, fix the plugin and run it again.
5. When it passes, commit: `team-status: phase <n> - <what changed>`.
6. Report in chat, in Persian, in at most five lines: what was built, the last line of `./check`, the commit hash. Then continue to the next phase.

## Stop and ask Jabbar when

- The same check still fails after three different fixes.
- A locked test looks wrong. Quote the test and explain why. Do not work around it.
- The work seems to need a file, dependency, service or feature that is not in `PLAN.md`.
- Phase 6 is finished. Do not push before he writes `push`.

## Never

- Add features, settings pages, database tables, build steps, npm or Composer packages, or external requests.
- Special-case the tests, silence errors with `@`, or add `phpcs:ignore` without a reason on the same line.
- Touch another WordPress on this machine. Only `./sandbox wp ...` is allowed.
- Read or copy anything from `/home/user/myapp/incsub`.
- Use `git push --force`, `git reset --hard`, or change the git identity of this repository.
- Say something passed unless you ran it and saw it pass.

## Code rules

- PHP 7.4 syntax, WordPress 6.4 or newer, namespace `OneNight\TeamStatus`.
- Sanitize on input, escape on output, check capability on every read and write.
- Every visible string is translatable with the text domain `team-status`.
- Plain JavaScript and CSS files. In JavaScript, insert user text with `textContent`, never `innerHTML`.
- Comments explain why, not what.
