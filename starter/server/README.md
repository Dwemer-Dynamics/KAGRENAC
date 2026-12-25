# Example Mod Server

Writes what NPCs say, speaks it, and remembers it. It is a PHP 8.4 server with a PostgreSQL database and a dashboard in
the browser. DwemerDistro installs, updates and starts it.

## Folders

| Folder | Holds |
| --- | --- |
| `api/` | Addresses for the game and the dashboard, one small file each |
| `managers/` | The rules: dialogue, history, settings, plugins |
| `drivers/` | One class per kind of outside service: language model, voice, speech recognition, the game |
| `workers/` | Background jobs: memory, plugin events, cleaning up |
| `core/` | Database: entities, queries, migrations |
| `lib/` | Small helpers that know nothing about the rest |
| `plugins/` | Add-ons. [How to write one](plugins/README.md) |
| `ui/` | The dashboard |
| `bin/` | Commands |
| `config/` | The private config, made at installation. Never commit it. |

## Life Of A Reply

1. `api/v1/dialogue/request.php` stores the request and answers the game.
2. After the answer, `DialogueManager` asks the game for details, builds the prompt and calls the language model.
3. `ReplySplitter` cuts the text into lines while it is still being written.
4. Each line gets its voice, is stored, and the doorbell rings.
5. The game fetches the line and reports what was heard. The line becomes history.

## Commands

Run them in this folder as the user `dwemer`.

| Command | Does |
| --- | --- |
| `php bin/check.php` | Checks syntax and that each layer keeps its place. Needs no database. |
| `php bin/migrate.php` | Brings the database up to date. Safe to repeat. |
| `bin/services.sh start\|stop\|restart\|status` | Runs the doorbell and the background jobs |
| `php bin/worker.php <name>` | Runs one background job once |
| `php bin/pair.php --out <file> --server-url <address>` | Writes the private client config |
| `php bin/smoke.php [address]` | Plays a whole dialogue. For an empty test database only. |

DwemerDistro runs the migrations and starts the services by itself. The doorbell port comes from DwemerDistro
(`DWEMER_MOD_WS_PORT`); outside of it, from `doorbell_port` in the config.

## Test On A Database Of Your Own

Never test on a database a player uses.

```bash
composer install
createdb example_mod_test
cp config/config.inc.tmpl.php config/config.inc.php   # then set a token and the database
php bin/migrate.php
bin/services.sh start
php bin/smoke.php
```

A new database uses the test connectors. They need no key and no internet.

## When Something Does Not Work

1. Open **Status** on the dashboard. It names the part that does not run.
2. Open **Activity**. It lists each reply and each call to a service, with the error.
3. Read the web server's error log. Every line of this server starts with `[example-mod]`.
4. Read `~/.example-mod-services/` for the doorbell and the background jobs.

## More

- [Rules For This Folder](AGENTS.md)
- [Coding Standards](coding-standards.md)
- [Protocol](../docs/protocol.md)
- [Recipes](../docs/recipes.md)
