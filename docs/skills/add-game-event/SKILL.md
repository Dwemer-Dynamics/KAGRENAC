---
name: add-game-event
description: Send a game event (entering a place, a gift, combat starting or ending) to the server, logged only or answered by an NPC. Use when the user wants the mod to notice or react to something that happens in the game.
---

# Add a game event

The contract is [PROTOCOL.md, POST event.php](../../../PROTOCOL.md#post-eventphp). The port
rules are [Port recipes, Game events](../../feature-recipes/PORT_RECIPES.md#game-events).
Design an automatic reaction first with
[Gameplay design, Automatic interactions](../../GAMEPLAY_DESIGN.md#automatic-interactions).

## The fixed types

`type` is one of `location_entered`, `item_given`, `combat_started` or `combat_ended`.
`text` is 1-300 characters describing what happened. Check that the server's health lists
`game_event` in `capabilities`.

A new type is a protocol change. It needs the server and the client changed together
([Changing the protocol](../../../PROTOCOL.md#changing-the-protocol)). Do it only when the
user asks, and never as a side effect.

## Choose the mode

- **`respond: false` (log only):** the server stores the event. No model call, no history,
  no actions. Use it to record what happened.
- **`respond: true` (the NPC reacts):** a normal turn through `run_turn()` in
  `lib/turn.php`, with the same reply, history, cancel, stale-reply and action rules as a
  typed line. It needs `npc.id`, `npc.name` and `player.name`.

## Rules

- **The port owns the trigger.** The game decides when to send. The server never triggers
  anything and has no queue. No model call ever runs from a game tick.
- **Bounded.** A minimum gap per type, a cap on lines and participants, dedupe, and drop
  events while work is busy. Record the values under "Port decisions" in the engine record.
- **The player comes first.** Never send a responding event while a turn is pending or a
  cancel for that NPC is still out; drop it and log that it was dropped. The player's own
  line replaces a pending automatic one.
- **No chains.** A generated line or a mod-made action never triggers another event.
- **Failure is silent.** On any failure nothing is said and the game carries on. No retry.
- Send only what the game actually read. Anything unread is `unavailable`.

## Check

- A log-only event returns `logged: true` and shows on **Control Panel > Logs**. That proves
  the server stored it, not that the game sent it at the right moment.
- Run the server checks in [Checks before finishing](../../../AGENTS.md#checks-before-finishing).
- The trigger, its bounds and the player taking over are in-game checks. Use the
  [request-game-test](../request-game-test/SKILL.md) skill, one check each.
