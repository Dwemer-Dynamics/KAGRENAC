# Recipes

The shortest way to add common things. Run `tools\mod.ps1 check` after each one, and update the guide it touches.

- [Action](#action)
- [Event](#event)
- [Setting](#setting)
- [Connector Driver](#connector-driver)
- [Dashboard Page](#dashboard-page)
- [Game Address](#game-address)
- [Table Or Column](#table-or-column)
- [Background Job](#background-job)
- [Question To The Game](#question-to-the-game)
- [Server Plugin](#server-plugin)

## Action

Something an NPC can do, such as `wave`. The model may only choose from what the game offers and the player allows.

1. **Plugin:** add the name to `offeredActions` in `readContext()`, only while the NPC can do it.
2. **Plugin:** `runtime.setActionHandler("wave", …)`. Check once more that it is possible, then do it.
3. **Dashboard:** the user adds `wave` under **Global Settings** > **Allowed Actions**. Actions are off by default.
4. **Test:** ask the NPC for it in the game. The model writes `[ACTION:wave]`, which the player never sees.

An action has only a name. Let the game choose the target. An action that needs more, such as an item, needs a protocol
change.

## Event

- **Every NPC should know:** `runtime.gameEvent("The player lit a fire.")`. No cost. For only the NPC the player faces,
  add `true`.
- **An NPC should react now:** `runtime.say("The player fell over.", "event")`. This calls the model, so limit it:
  [Automatic Reactions](gameplay-design.md#automatic-reactions).

Write events as short, plain facts. They need no server change.

## Setting

1. Add a row to `SETTINGS` in `server/managers/Config/SettingRegistry.php`: group, label, type, default and help. Types are
   `text`, `long_text`, `number`, `toggle`, `names` and `connector`.
2. Read it with `$settings->get('group.name')`.

The dashboard shows it by itself, under Global Settings, Profiles and each NPC. The closest one wins: NPC, profile, global,
default. Add `'global_only' => true` when it makes no sense for a single NPC. No migration is needed.

## Connector Driver

1. Add a class in `server/drivers/llm/`, `tts/` or `stt/`. Implement the interface in that folder:

   | Kind | Method |
   | --- | --- |
   | `LlmDriver` | `stream()` gives the text to a callback piece by piece, and stops when the callback returns false |
   | `TtsDriver` | `speak()` returns a WAV file |
   | `SttDriver` | `transcribe()` returns the text of a WAV file |

2. Add it to `ConnectorManager::DRIVERS`.
3. The user makes a connector with it on the **Connectors** page and presses **Test**.

Many services speak an OpenAI-compatible protocol. Try the existing drivers with another address first. Use `HttpClient` for
calls. It never repeats one.

## Dashboard Page

1. `server/ui/src/Pages.php`: add a row to `ROUTES` and a method with the same name that reads what the page shows.
2. `server/ui/templates/pages/<name>.twig`: the page. Use the building blocks in `ui.twig`.
3. `server/ui/nav.php`: the menu entry. Capitalize each word.
4. Buttons that change something call an address under `server/api/v1/ui/`:
   [Dashboard API](../server/api/v1/ui/README.md). Pages only read.
5. Look at it at 1920, 900 and 390 px.

## Game Address

Think first: does an existing [message](protocol.md) already do it?

1. Add a file under `server/api/v1/` that returns a function. Copy the shape of `message/waiting.php`.
   Do not give a folder the name of an address, such as `messages/`: Apache would open the folder instead.
2. Add it to `ROUTES` in `server/api/index.php`.
3. Put the work in a manager.
4. Add the call to `client/src/ai_client` and describe it in [protocol.md](protocol.md).

## Table Or Column

1. Add `server/core/dbmanager/migrations/Version<YYYYMMDDhhmmss>.php`. Copy the shape of the first one. Never edit a
   migration that was released.
2. Add the queries to a DAO in `server/core/dbmanager/dao/`.
3. On a test database, run `php bin/migrate.php` twice. The second run must have nothing to do.

A migration must keep the player's data. DwemerDistro makes a backup before each update.

## Background Job

For work nobody waits for, such as summaries.

1. Extend `AbstractWorker` in `server/workers/`. `step()` does one small piece and returns false when nothing is left.
   `EVERY_SECONDS`, `MAX_SECONDS` and `MAX_STEPS` keep it short.
2. Add it to `AbstractWorker::ALL`.
3. Run it once: `php bin/worker.php <name>`. It ends with 0 when it is done, 10 when more is left and 1 when it failed.

A job never calls paid services unless a setting that is off by default allows it.

## Question To The Game

The server can ask the running game for facts while it writes a reply.

1. **Server:** add the method to `GameRpcManager::METHODS` and ask with `GameRpcManager::ask()`. Go on without the answer
   when there is none.
2. **Plugin:** `runtime.rpc().add("inventory.list", …)` before `start()`. It runs on the game thread, so be quick.
3. **Protocol:** add a row to [the table](protocol.md#questions-to-the-game).

## Server Plugin

For something a user can turn on and off, without changing the mod itself: [Plugins](../server/plugins/README.md).
