---
name: add-action
description: Checklist for adding an NPC action (such as follow, wave or attack) across the server, protocol and client. Use when the user asks an NPC to do something in the game.
---

# Add an action

An action touches the server, the protocol and the game client. Missing one part means
the action is silently refused or, worse, runs without a check. Follow
[WAVE_ACTION.md](../../../WAVE_ACTION.md) for the worked steps; this is the checklist.

## Before you start

- The user asked for this action. Do not add actions on your own.
- [ENGINE_PACK.md](../../engine-packs/ENGINE_PACK.md) cites the game mechanism that performs
  it. No guessed hooks or addresses.
- You know its target (always the request's `npc.id`) and its preconditions, such as
  "companion loaded and alive".

## Every place, in one change

1. **Server catalog:** one entry in `ActionCatalog::KNOWN` (`lib/action_catalog.php`) with
   its prompt hint and target rule.
2. **Server allowlist:** `allowed_actions` in the private config, through
   `project.ps1 configure -AllowedActions`. Never commit it in shipped config before
   in-game proof.
3. **Protocol:** document the action in [PROTOCOL.md](../../../PROTOCOL.md). If a version-1
   client would misread it, bump the protocol in server and client together.
4. **Client handler:** one explicit handler registered with
   `TurnRuntime::setActionHandler()` and one `GameAdapter` method. Never map action names to
   console commands, scripts or paths.
5. **Client allowlist:** the client's own `allowed_actions`.

## Rules

- A tag from the model is a request, not a result. `handled` means the handler ran. Report
  the outcome only after the game observed it.
- Before running, the handler checks the reply is current, `isSameNpc()` passes, the target
  matches and the preconditions still hold.
- Obvious commands (a button or fixed phrase) go straight to the handler with no model call.
  No model call ever runs from a game tick.

## Check

- Run the checks in [WAVE_ACTION.md, Prove both allowlists](../../../WAVE_ACTION.md#4-prove-both-allowlists).
- Pass the gates in
  [Awareness and actions](../../feature-recipes/PORT_RECIPES.md#awareness-and-actions):
  cited mechanism, guarded local check, then in-game verification.
- Report the in-game result separately. See the [evidence-report](../evidence-report/SKILL.md)
  skill.
