---
name: performance
description: Keep turns, pages and workers fast and bounded, and prove speed claims with timings. Use when a change touches a turn, a page, a query, polling, a worker or a slow report.
---

# Performance

Players notice the wait before an NPC answers. Keep the path from player input to first
words short, and measure before claiming anything is faster.

## Latency

- Write down the time budget for each player-facing path: first words, first audio and
  total. Enforce it with deadlines, not hope.
- Do the cheap checks first. Validate the request, the NPC and the state before any model,
  voice or database-heavy call.
- Interactive requests read stored or cached data. Slow fetches and large rebuilds belong in
  a worker, prepared ahead of time.
- No model call from a game tick or frame. Calls start only from player input or a bounded
  event.

## Database

- No query per row in a loop. Fetch in one query or a batch.
- Every list query has a `LIMIT` and an index that supports it. Check with `EXPLAIN`.
- Keep transactions short and database-only.

## Pages and polling

- Opening a page does no heavy work: no full scans, backups or provider calls. Do that only
  when the user asks.
- Avoid polling. If you must poll, give it a fixed interval, pause it when the browser tab is
  hidden, and replace it with a push signal where one exists.

## Workers

This template has no background workers or queues; add them only when the user asks
(AGENTS.md, Keep it simple). Where a mod has them:

- A fixed number of workers with bounded queues. Each job has a time limit.
- Workers do a bounded amount of work per run and pick up where the data says, not from a
  saved cursor.
- Build health and statistics from logs you already write before adding new tables, timers
  or pollers.

## Check

- Time the path before and after the change, on realistic data, and put the numbers in the
  pull request. See the [evidence-report](../evidence-report/SKILL.md) skill.
- Count the queries a request runs. `EXPLAIN` each new one.
- Open each changed page against a large data set and time it.
- Search the diff for `setInterval`, `sleep`, unbounded loops and queries without `LIMIT`.
