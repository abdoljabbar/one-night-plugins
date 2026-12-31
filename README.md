# One Night Plugins

This collection was vibe-coded in one night to burn leftover AI tokens. It is a sandbox and a handful of small WordPress plugins, not a product.

## Plugins

- **Team Status** (`plugins/team-status`): people with `edit_posts` can see who is online in wp-admin and pick an emoji status.

## Sandbox

A disposable local WordPress lives outside the repo and binds to localhost only.

```
./sandbox up
```

Ready at `http://127.0.0.1:8947/wp-admin/`

| User     | Role         | Password |
| -------- | ------------ | -------- |
| `jabbar` | administrator | `vibe`  |
| `maya`   | editor        | `vibe`  |
| `leo`    | author        | `vibe`  |
| `sam`    | subscriber    | `vibe`  |

```
./sandbox wp plugin activate team-status
./sandbox down
```

## Checks

`./check <phase>` verifies the contract files, PHP syntax, the coding standard in `tools/`, then the acceptance tests for that phase and every earlier one.

```
./check 1
./check 2
./check 3
./check 4
./check 5
./check 6
```

Phases 4 and 5 also run the Playwright tests in `acceptance/browser.spec.js`. Phase 6 checks that this README, the GitHub workflow, and the plugin readme exist.
