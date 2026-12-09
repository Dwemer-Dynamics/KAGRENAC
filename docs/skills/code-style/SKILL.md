---
name: code-style
description: How to write and review code in a mod so it stays small, readable and honest about failures. Use before writing or reviewing any server, client or port code.
---

# Code style

These add to [Keep it simple](../../../AGENTS.md#keep-it-simple) in AGENTS.md. Where a
repository has its own coding standards file, follow it first; these rules fill the gaps.

## Keep it simple

- Write the plainest code that does the job. Add no new framework, autoloader, container,
  base class or "for later" option unless the user asks. If the repository already uses
  one (a package manager, an ORM, a template engine), use it the way it already does.
- Keep each function at one level of detail. Entry points (endpoints, plugin start-up)
  only call the steps in order; the steps do the work.
- Keep code inline when a helper would be called once. Extract a helper only when it is
  reused, gives a real test seam, or keeps a function at one level of detail. Keep it near
  its caller.
- A few repeated, readable lines beat an extra layer. Do not split a short function into
  several tiny ones.
- Bound everything that can grow: request bodies, queues, lists, retries and waits.

## Say each thing once

- Each action, setting, table and limit has one home. Read from it; never copy its list.
  In this template: actions in `ActionCatalog` (`lib/action_catalog.php`), migrations in
  `SCHEMA_MIGRATIONS` (`lib/app.php`), settings in `config/config.example.php`.
- Before adding a name, search for it. If it already exists elsewhere, reuse that.
- Some changes must touch several places by design (an action needs the server, the
  protocol and the client). Use the matching skill's checklist so none is missed.

## No dormant code

- Every new table, column, setting, protocol field or helper needs code that uses it in the
  same change, or in its linked pull request when one feature spans a server and a game
  repository. Do not add "foundations" for a later feature.
- Do not keep dead branches, unused parameters or commented-out code.

## Fail loudly, degrade on purpose

- Never return a reply that looks like success, an invented value or a silent default for
  required data.
- When the design says an optional step may fail and the rest continues (for example, the
  text is shown when voice fails), log it as a warning with the reason and carry on. Say in
  the code comment that the fallback is deliberate.
- Do not guard the project's own functions or classes with `function_exists()` or
  `class_exists()` to hide missing code. Checking for an optional PHP extension is fine.
- Do not swallow errors with an empty `catch`. In this template, log with `app_log()` and
  reply with `fail()` (both in `lib/app.php`) and a short error code.

## Logging

- ERROR: the operation failed. WARN: something failed but was handled. INFO: once per
  operation. DEBUG: per call or per tick, off by default.
- Include the request ID when there is one.
- Never log keys, tokens, prompts, transcripts, audio or provider bodies.

## Comments and plain English

- Follow the repository's comment rule. Some require a comment on every function or method
  (two lines for complex ones). Otherwise, add one when the role is not obvious from the
  name.
- Give each new file a one-line purpose comment at the top.
- Comments say why and what, in short plain sentences. Comments, logs, errors and commit
  messages avoid jargon when a plain word works.

## Check

- Search the diff for new names that appear in only one place (possible dormant code) and
  for names already declared elsewhere (possible duplicates).
- Search the diff for empty `catch` blocks, `?? ''` or `?? 0` on required values, and
  `function_exists` or `class_exists` on project code.
- Search new log lines for secrets or player text.
- Read new comments and messages once for clarity.
