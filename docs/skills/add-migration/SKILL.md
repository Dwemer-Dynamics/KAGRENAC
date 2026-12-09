---
name: add-migration
description: Add a database table, column or index to a KAGRENAC mod safely. Use for any change under sql/ or to SCHEMA_MIGRATIONS.
---

# Add a migration

The rules are in AGENTS.md under [Database](../../../AGENTS.md#stable-boundaries). This is the
procedure.

## Before you start

- Confirm the feature needs stored data. Prefer an existing table or column.
- Something in the same change must read the new table or column. See the
  [code-style](../code-style/SKILL.md) skill, "No dormant code".

## Steps

1. Add a new file `sql/NNN_name.sql`, using the next number. Never edit a file that has
   already been applied, even on your own machine.
2. Make it safe to run twice: `CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`,
   `CREATE INDEX IF NOT EXISTS`.
3. Create a table or column before any statement that uses it.
4. Keep existing user data and values. Give new columns a default that keeps today's
   behaviour.
5. Start the file with a short comment saying what it stores and why.
6. Append the name to `SCHEMA_MIGRATIONS` in `lib/app.php`, in order.
7. Query it only through `db_query()` with parameters. Keep transactions database-only: no
   HTTP or model calls inside them.

## Check

- Against a disposable database, never your real one:
  - `php scripts/migrate.php` on a fresh database, then run it again. The second run must
    apply nothing.
  - Run it on a database at the previous migration (the upgrade path).
- `health.php` reports the new `schema` equal to `expected_schema`.
- If `migrate.php` exits `3`, `sql/` and `SCHEMA_MIGRATIONS` do not match. See
  [Troubleshooting](../../../SETUP.md#troubleshooting).
