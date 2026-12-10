# Script VM family notes

Known traps for a port where mods are scripts run by a virtual machine inside the game:
embedded Lua engines, Papyrus-style compiled script languages, and proprietary XML or script
languages. These notes are a starting point for recon, not evidence. Record what you find in
your copy of [ENGINE_PACK.md](ENGINE_PACK.md) and follow
[Engine planning](../ENGINE_PLANNING.md) and
[script engines and an external helper](../feature-recipes/PORT_RECIPES.md#script-engines-and-an-external-helper).

## When this applies

- Mods ship as source scripts (`.lua`, `.xml`, a custom extension) or compiled script files
  in a mod or data folder, with no native DLL of their own.
- The game or its community documents a script API: callbacks, entity reads, UI calls.
- The game exposes no safe HTTP or dynamic audio to scripts. Check for your game.

## Loader options and the order to try them

1. **The game's own script and mod system**, with its documented mod list or load order.
2. **A documented extension** of that system (an extended function set or a loader's
   sidecar hook) only for a gap the stock API cannot fill.
3. **A hidden helper** for HTTP and audio, started as
   [automatic load and connect](../ENGINE_PLANNING.md#automatic-load-and-connect) allows.

## First read-only probe

Before you trust the language, test its basics on the installed build and record results:

- **Text matching.** Is there real regex, a smaller pattern language, or nothing?
- **Formatting.** How numbers and strings print, including floats, large numbers and locale
  thousand separators. A number that prints as `1,234` can break a parser.
- **Limits.** File-name length, path characters, string length and file count limits.
- **Compiler output versus intent.** Check operator precedence and short-circuit rules.
  For compiled languages, compile, decompile and compare with what you meant.
- **Offline checks.** Find an interpreter, compiler or CLI that runs outside the game, so
  parsers and formatters can be checked without a launch. Note where it differs from the game.

## Known traps

- **Thick scripts.** Keep scripts thin: entity reads, input, display and action handlers.
  No network, model, prompt or retry logic in the game VM.
- **Mailbox bridges.** A file mailbox needs a deadline on every request, whole-record
  writes and rejection of partial or colliding records. Never evaluate text read from it.
- **Unaccepted commands.** Decide how a command settles when the game never accepted it
  (script not loaded, save changed, VM busy): expire it after its deadline and report it as
  not run, never as done.
- **Flickering liveness.** A heartbeat that flips between alive and dead on one late write
  makes the status unusable. Use bounded clocks and a short grace period before you change
  state, and stop the heartbeat when game updates stop.
- **State saved with the game.** Papyrus-style VMs can store script state in saves. A
  removed or changed script can leave old state behind. Plan upgrades with that in mind.
- **Script I/O switches.** Some sandboxes need a mod-menu or settings switch to allow file
  I/O. The game may rewrite its settings file; do not assume an edit survives.

## Threading and input

- Script callbacks run when the VM schedules them, which may not be every frame. Some VMs
  pause scripts in menus or loading screens. Measure it; do not assume it.
- Long loops can be cut off or slow the game. Keep each callback small and bounded.
- Use the game's own text field and input mode for the composer, and restore controls on
  send, Esc, pause, loading and death.

## Audio

Script APIs rarely play a new WAV at runtime. A helper can play it, which is audible but
not positional. Play it only while its subtitle and NPC are still current
([voice](../feature-recipes/PORT_RECIPES.md#voice-optional)).

## Packaging and updates

- Track script sources in the repo. Build compiled output from recorded inputs: compiler
  version, flags, imported headers and their hashes. Never hand-edit compiled files.
- Ship only your scripts and data in the mod folder
  ([packaging](../feature-recipes/PORT_RECIPES.md#packaging)). Never put credentials in
  scripts or mailbox files.
- A game update can change the script API. Re-run the basics probe after each update.

## Checks

- Basics probe results recorded for the pinned build.
- Parsers and formatters checked with the offline interpreter or compiler.
- Compile and decompile round-trip matches intent for changed scripts.
- Mailbox deadline, settle and liveness behaviour checked with fixtures.
- [Installed startup acceptance](../ENGINE_PLANNING.md#installed-startup-acceptance) filled.
