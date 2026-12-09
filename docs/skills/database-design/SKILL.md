---
name: database-design
description: Design tables, keys, constraints and indexes for a mod's PostgreSQL database. Use before adding or reshaping a table, and when reviewing schema changes.
---

# Database design

Let the database enforce the rules it can. Then use the
[add-migration](../add-migration/SKILL.md) skill to ship the change.

## Tables and keys

- Every table has a primary key.
- Rows that other systems refer to (the game, another table, an export) get a stable ID: a
  UUID or a natural key. Never expose or reuse a serial number as an outside identity.
- Prefer one table with a type column over several near-duplicate tables. Keep per-type
  rules as `CHECK` constraints.
- Use the repository's table prefix (`ex_` in this template) and snake_case names. Name
  constraints and indexes `<table>_<purpose>`.

## Rules in the database

- Use named `CHECK` constraints for enums, ranges, text length and "this column is set only
  in this state".
- Make "only one at a time" and idempotency rules unique or partial unique indexes, not
  application checks.
- Every reference is a foreign key with a chosen `ON DELETE`: `CASCADE` for rows owned by the
  parent, `SET NULL` for optional links.

## Columns

- Store times as `timestamptz` in UTC. Keep in-game time in its own columns.
- Use real columns for anything you filter, join or constrain. Use JSONB only for opaque or
  variable data, with a `CHECK` on its size or shape.
- Cap free text length. The database is UTF-8; test a non-ASCII round trip.
- Add a column only with code that reads it (see the [code-style](../code-style/SKILL.md)
  skill). Drop columns nothing reads, following the branch rules in add-migration.

## Growth and speed

- Every table that grows says how long rows are kept and what removes them, with an index
  that supports that removal.
- Add an index for each new query path. Check the plan with `EXPLAIN` on realistic row
  counts.
- Give list queries a `LIMIT`.

## Check

- Read the DDL: primary key, stable outside ID, named constraints, foreign keys with
  `ON DELETE`, `timestamptz`.
- On a disposable copy, insert one invalid row for each new constraint and confirm it is
  rejected.
- Run two inserts at once for each "only one" rule and confirm one is refused.
- `EXPLAIN` each new query.
