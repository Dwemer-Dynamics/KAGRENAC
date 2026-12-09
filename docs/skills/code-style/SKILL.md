---
name: code-style
description: How to write and review code in a KAGRENAC mod so it stays small and readable. Use before writing or reviewing any server, client or port code.
---

# Code style

These add to [Keep it simple](../../../AGENTS.md#keep-it-simple) in AGENTS.md. Read that first.

## Keep it simple

- Write the plainest code that does the job. No framework, autoloader, container, base class
  or "for later" option unless the user asks.
- Keep code inline when a helper would be called once. Extract a helper only when it is
  reused, gives a real test seam, or makes the code clearly easier to read. Keep it near its
  caller.
- A few repeated, readable lines beat an extra layer. Do not split a short function into
  several tiny ones.

## Say each thing once

- Each action, setting, table and limit has one home. Read from it; never copy its list.
  Examples: actions live in `ActionCatalog` (`lib/action_catalog.php`), migrations in
  `SCHEMA_MIGRATIONS` (`lib/app.php`), settings in `config/config.example.php`.
- Before adding a name, search for it. If it already exists elsewhere, reuse that.
- Some changes must touch several places by design (an action needs the server, the
  protocol and the client). Use the matching skill's checklist so none is missed.

## No dormant code

- Every new table, column, setting, protocol field or helper needs code that uses it in the
  same change. Do not add "foundations" for a later feature.
- Do not keep dead branches, unused parameters or commented-out code.

## Fail loudly

- An optional feature that is off or broken returns a clear error. Never return a reply that
  looks like success, an invented value or a silent default for required data.
- Do not guard the project's own functions or classes with `function_exists()` or
  `class_exists()` to hide missing code. Checking for an optional PHP extension (such as
  `posix_geteuid` or `opcache_invalidate`) is fine.
- Do not swallow errors with an empty `catch`. Log with `app_log()` and reply with
  `fail()` (both in `lib/app.php`) and a short error code.

## Plain English

- Comments, logs, errors, commit messages and docs use short, plain sentences that say what
  the code does.
- Give each new file a one-line purpose comment at the top, as the existing files do. Add a
  short comment above a function when its role is not obvious from its name.

## Check

- Search the diff for new names that appear in only one place (possible dormant code) and
  for names already declared elsewhere (possible duplicates).
- Search the diff for empty `catch` blocks, `?? ''` or `?? 0` on required values, and
  `function_exists` or `class_exists` on project code.
- Read new comments and messages once for clarity.
