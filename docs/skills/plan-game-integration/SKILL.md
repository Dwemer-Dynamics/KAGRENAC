---
name: plan-game-integration
description: Survey the installed game, choose a loader, run a first read-only probe and write the readiness decision before any port code. Use for PROJECT.md stage 2, or whenever a game mechanism is unknown.
---

# Plan the game integration

The full method is [Engine planning](../../ENGINE_PLANNING.md). This is the order and the
checks people skip. Start from the engine-family notes in
[docs/engine-packs/](../../engine-packs/) (`unreal.md`, `unity-mono.md`, `script-vms.md`,
`native-cpp-loaders.md`) as leads, then check them against this game build.

## Steps

1. **Survey the installed game.** Record the exact build: store and store build, edition,
   executable path, architecture and SHA-256. Note any beta or mod-kit branch the store
   offers, because loaders often support only one build. List installed loaders, their
   versions and existing mods. Inspect before installing or replacing anything
   ([Survey the installation](../../ENGINE_PLANNING.md#1-survey-the-installation)).
2. **Pick the loader by engine family.** Prefer the game's own mod or script support, then
   an established loader cited as compatible with this exact build, then a bounded native
   investigation. Use [the tool catalogue](../../research/MODDING_TOOLS.md) as a shortlist
   and read the chosen tool's current upstream docs.
3. **Cite sources.** Each mechanism gets a file, function, property or primary-source link
   and the game build it applies to. Unknown is a valid answer; a guess is not.
4. **One bounded, read-only probe.** Write down what it reads, where its output goes (a
   disposable folder) and when it stops. It changes no save and no game file it does not own.
   A probe that needs the live game waits for the user to launch it
   ([request-game-test](../request-game-test/SKILL.md)).
5. **Record.** Detail goes in `ports/<engine>/PLAN.md` and an engine evidence record
   ([ENGINE_PACK.md](../../engine-packs/ENGINE_PACK.md)). The short summary goes in the
   PROJECT.md integration plan.
6. **Readiness decision.** Chosen architecture, qualified facts, unknowns with their next
   probe, initial capabilities (no actions is valid) and acceptance
   ([Write the readiness decision](../../ENGINE_PLANNING.md#4-write-the-readiness-decision)).

## Test the script language before trusting it

Game script languages often differ from what their docs or a similar language suggest.
Before building on a feature, prove it with a tiny test:

- regular expressions or pattern matching, if the code uses them;
- string and number formatting (decimals, large numbers, padding, text encoding);
- file-name and path length limits, and allowed characters;
- what the compiler actually produced, compared with what the source meant;
- an offline interpreter or compiler run, when one exists, before any in-game test.

Record each result with the build it ran on in `ports/<engine>/PLAN.md`.

## Rules

- Never invent an entry point, export, offset or API. Asset names are leads, not APIs.
- Never route through protected online play or bypass anti-cheat.
- Server and provider work does not wait for this stage.
- Stage 2 is `done` only when the Gameplay design rows are filled and every plan row is
  cited, or Unknown with an option chosen ([PROJECT.md](../../../PROJECT.md)).
- A blocked mechanism blocks its slice, not the whole project. Name it and its next probe.
