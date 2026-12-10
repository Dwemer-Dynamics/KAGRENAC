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
- The mod's own `ports/<engine>/ENGINE_PACK.md` (from the
  [template](../../engine-packs/ENGINE_PACK.md)) cites the game mechanism that performs
  it. No guessed hooks or addresses.
- The actor is always the NPC the request was sent to. Decide its target rule:
  `request_npc` (it gets that NPC as `args.target_id`) or `null` (no `args`, like `wave`).
- Write down its preconditions, such as "companion loaded and alive".

## Every place, in one change

1. **Server catalog:** one entry in `ActionCatalog::KNOWN` (`lib/action_catalog.php`) with
   its prompt hint and target rule.
2. **Mock reply (optional, for testing):** a branch in `mock_reply()` (`lib/llm.php`) so mock
   mode can request it.
3. **Server allowlist:** `allowed_actions` in the private config, through
   `project.ps1 configure -AllowedActions`.
4. **Protocol:** document the action in [PROTOCOL.md](../../../PROTOCOL.md). An optional
   action in the existing shape needs no version bump; anything a version-1 client would
   misread needs a bump in server and client together.
5. **Client handler:** one `GameAdapter` method and one explicit handler registered with
   `TurnRuntime::setActionHandler()`. Never map action names to console commands, scripts or
   paths.
6. **Client allowlist:** `allowed_actions` in the private client `config.json`. Add it to
   `client/config.default.json` only to ship it on purpose, after in-game proof.

## Rules

- A tag from the model is a request, not a result. `handled` means the handler ran. Report
  the outcome only after the game observed it.
- Before running, the handler checks the reply is current, `isSameNpc()` passes, the target
  matches and the preconditions still hold.
- Obvious commands (a button or fixed phrase) go straight to the handler with no model call.
  No model call ever runs from a game tick.

## Check

- Build x64 and x86 with `client/scripts/build.ps1`, lint PHP and run the server smoke checks.
- Run the cases in [WAVE_ACTION.md, Prove both allowlists](../../../WAVE_ACTION.md#4-prove-both-allowlists).
- Pass the gates in
  [Awareness and actions](../../feature-recipes/PORT_RECIPES.md#awareness-and-actions):
  cited mechanism, guarded local check, then in-game verification.
- Report the in-game result separately. See the [evidence-report](../evidence-report/SKILL.md)
  skill.
