---
name: debug-a-turn
description: Find why an NPC did not reply, replied wrongly, ignored an action, stayed silent or was slow. Use when a turn, event, action, voice line or service fails.
---

# Debug a turn

Find the cause from evidence before changing code. Do not guess and patch.

## Steps

1. **Check the services are up.** The server's health URL answers 200. Any worker or voice
   service it needs is running (`service <name> status` or its own `/health`; the distro has no
   systemd) and listening on the expected port. A 503 during start-up is normal; check again after it has started.
2. **Get the request ID.** This template's client prints it on its `Trace:`, `Event` or
   `Decision:` line, and server replies carry it in `request_id` and `X-Request-Id`. If the
   mod has no request IDs, use the timestamp and NPC instead.
3. **Read the server log for that request.** In this template, use the dashboard **Logs**
   page filtered by request ID; see
   [Troubleshooting by request ID](../../../START_HERE.md#troubleshooting-by-request-id).
   Otherwise use the mod's own log folder or the web server error log.
4. **Match the error code.** In this template, look it up in
   [SETUP.md, Troubleshooting](../../../SETUP.md#troubleshooting).
5. **Check the service it called.** For voice, speech, embeddings or NPC selection, read the
   service's log, or this template's **Connector calls** page, for the same request.
6. **Check the game side.** Read the plugin log for the same request: was the reply
   applied, ignored as stale, dropped because the NPC was gone, or cancelled?
7. **If it was slow,** record where the time went: queue wait, model first words, voice, and
   game apply. See the [performance](../performance/SKILL.md) skill.

## Common causes

| Symptom | Usual cause |
|---|---|
| No reply, `409 stale` | A newer turn or cancel came first. Expected; nothing to fix. |
| `401 unauthorized` | Client token does not match the server. Pair again. |
| `503 schema_mismatch` | A new migration is missing from the migration list. |
| Action listed under rejected | Not in both allowlists, or no client handler. See [add-action](../add-action/SKILL.md). |
| Reply ignores the profile | The NPC ID has no profile and no default profile is set. |
| History or bio belongs to another NPC | The port's `npc.id` is not stable. Use an ID that survives saves, reloads and mod changes, never the display name. |
| Voice silent | Service not running or off in config. Check before changing code. |
| Permission denied writing a file | The file's owner or mode is wrong. See [runtime-permissions](../runtime-permissions/SKILL.md). |

## Rules

- Correlate timestamps across the plugin, server and service logs before naming a cause.
- Separate the current failure from old log noise.
- Never log keys, prompts, transcripts or audio while debugging. Remove any temporary
  logging before committing.
