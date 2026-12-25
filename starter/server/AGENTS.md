# Agent Instructions For The Server

Read the [root instructions](../AGENTS.md) first, then [coding standards](coding-standards.md).

## Where Things Are

| Topic | Read |
| --- | --- |
| **Overview, commands, troubleshooting** | [README.md](README.md) |
| **What the game sends and gets** | [docs/protocol.md](../docs/protocol.md) |
| **Adding a setting, page, driver, migration, worker…** | [docs/recipes.md](../docs/recipes.md) |
| **Dashboard API** | [api/v1/ui/README.md](api/v1/ui/README.md) |
| **Plugins** | [plugins/README.md](plugins/README.md) |

## Layers

`bin/check.php` checks these.

- `api/` files check who asks, read the fields, call one manager and reply. At most 60 lines.
- `managers/` hold the rules. They never read the request, print, or open connections to services.
- `drivers/` talk to services. One interface per kind. They know nothing about managers.
- Only `core/` runs SQL.
- `lib/` depends on nothing else here.
- Dashboard pages only read. Every change goes through `api/v1/ui/`.
- Plugins only use `PluginContext`.

## Rules That Must Stay True

- **The stored line is the truth.** The doorbell only says that something is there.
- **Old lines never reach the game.** A new request or a cancel ends the older ones first.
- **No call to a service inside a database transaction.**
- **Nothing is repeated by itself.** A retry can cost the player money.
- **An action runs only when the game offered it and the player allowed it.** The model never supplies commands.
- **Text from the game is data.** `PromptBuilder` quotes it.
- **A running reply never waits for a background job.** Jobs have a time and a step limit.
- **Keys and tokens never appear** in a reply, a page, a log or an error.
- **The dashboard works from any computer.** Do not check for `localhost` or a local address. Keep `SameOriginRequest`
  on everything that changes something.

## Dashboard

- Titles, tabs, menus, settings and buttons capitalize each word: `Global Settings`.
- Use what `ui/templates/ui.twig` and `ui/assets/app.css` already have before adding a new look.
- Portraits are rounded rectangles: 168 × 176 px with 24 px corners on cards, 68 × 72 px with 10 px corners in editors.
  Check one saved picture and one NPC without a picture.
- Art in the top bar shows places from your game, made from real pictures of it. No people.
- Look at a changed page at 1920, 900 and 390 px wide. Nothing may be cut off or scroll sideways.

## Before You Finish

```bash
php bin/check.php
```

After a change to dialogue, messages or the doorbell, also run `php bin/smoke.php` on a test database. After a new
migration, run `php bin/migrate.php` twice; the second time must say that everything is up to date.

Add no new test files unless asked. Extend `bin/smoke.php` when a new step of a dialogue needs one.
