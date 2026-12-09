---
name: debug-a-turn
description: Find why an NPC did not reply, replied wrongly, ignored an action or stayed silent. Use when a turn, event, action or voice line fails.
---

# Debug a turn

Find the cause from evidence before changing code. Do not guess and patch.

## Steps

1. **Get the request ID.** The client prints it on its `Trace:`, `Event` or `Decision:` line.
   Every server reply carries it in `request_id` and the `X-Request-Id` header.
2. **Read the server log for that ID.** Use the dashboard **Logs** page filtered by request
   ID. See [Troubleshooting by request ID](../../../START_HERE.md#troubleshooting-by-request-id).
3. **Match the error code.** Look up the HTTP status and short error code in
   [SETUP.md, Troubleshooting](../../../SETUP.md#troubleshooting).
4. **Check the service it needed.** For voice, embedding or NPC selection, read the
   dashboard **Connector calls** page for the same request.
5. **Check the game side.** Read the plugin log for the same ID: was the reply applied,
   ignored as stale, dropped because the NPC was gone, or cancelled?

## Common causes

| Symptom | Usual cause |
|---|---|
| No reply, `409 stale` | A newer turn or cancel came first. Expected; nothing to fix. |
| `401 unauthorized` | Client token does not match the server. Pair again. |
| `503 schema_mismatch` | A new `sql/` file is missing from `SCHEMA_MIGRATIONS`. |
| Action listed under rejected | Not in both allowlists, or no client handler. See [add-action](../add-action/SKILL.md). |
| Reply ignores the profile | The NPC ID has no profile and no default profile is set. |
| History or bio belongs to another NPC | The port's `npc.id` is not stable. Use an ID that survives saves, reloads and mod changes, never the display name. |
| Voice silent | Service not running or off in config. Check before changing code. |

## Rules

- Correlate timestamps across the plugin, server and service logs before naming a cause.
- Separate the current failure from old log noise.
- Never log keys, prompts, transcripts or audio while debugging. Remove any temporary
  logging before committing.
