---
name: add-migration
description: Add or change a database table, column, index or stored data safely, with plain SQL files or a migration library. Use for any schema or data migration.
---

# Add a migration

Design the tables first with the [database-design](../database-design/SKILL.md) skill. The
template's rules are in AGENTS.md under [Database](../../../AGENTS.md#stable-boundaries).

## Rules for every migration

- Never edit a migration that has been applied anywhere, even on your own machine. Add a new
  one.
- Safe to run twice: `CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`,
  `CREATE INDEX IF NOT EXISTS`.
- If the mod offers several branches, users switch between them in both directions. Every
  branch must then accept a database migrated by any other: additive changes only, never
  drop or rename what another branch still reads, and do not fail on unknown tables or
  columns.
- Never rewrite values users chose unless the feature needs it and the pull request says so.
  A new column gets a default that keeps today's behaviour.
- Refuse unexpected existing state with a clear message instead of overwriting it.
- Select data rows by stable keys, never by auto-increment ID ranges.
- Create a table or column before any statement that uses it. No HTTP or model calls inside
  a migration.
- Start each migration with a short header: what it stores, why, what a second run does, and
  whether it can be reversed.
- Migrations run as the app's own database user, never root, and must not create or alter
  database roles. A failed update does not undo migrations that already ran, so back up
  first.

## This template: numbered SQL files

1. Add `sql/NNN_name.sql` with the next number. Check the base branch and open pull requests
   first; if another change took that number, renumber yours after rebasing.
2. Do not add transaction statements (`BEGIN;`, `COMMIT;`). `scripts/migrate.php` already
   runs each file in its own transaction. A `BEGIN` inside a function body is fine.
3. Append the name to `SCHEMA_MIGRATIONS` in `lib/app.php`, in order.
4. Query it only through `db_query()` with parameters.

## Migration libraries and versioned files

Some repositories use timestamped migration classes or paired up/down files instead.

- Follow the repository's naming. After merging the base branch, check that no migration of
  yours now sorts before one that is already applied; rename it if so.
- Give every migration a working `down()`. If it truly cannot be reversed, make `down()`
  stop with a "restore a backup" message. Never leave it empty.
- Building an index on a large live table may need a migration outside a transaction. Say so
  in the header.

## Check

Use a disposable database, never your real one. In this template, see
[A separate copy with its own database](../../../SETUP.md#a-separate-copy-with-its-own-database).

- Fresh install: migrate, then migrate again. The second run must change nothing.
- Upgrade: migrate a copy at the previous release first, then run the new migration.
- Values survive: seed every legal value, including NULL and edge cases, then run up (and
  down, where it exists) and compare the rows.
- The health check reports the expected schema. In this template, if `migrate.php` exits
  `3`, `sql/` and `SCHEMA_MIGRATIONS` do not match; see
  [Troubleshooting](../../../SETUP.md#troubleshooting).
