# Native C++ loader family notes

Known traps for a port that loads a native DLL into the game: script extenders (for example
Bethesda-style extenders or RED4ext) and DLL-proxy loaders. These notes are a starting point
for recon, not evidence. Record what you find in your copy of [ENGINE_PACK.md](ENGINE_PACK.md)
and follow [Engine planning](../ENGINE_PLANNING.md). The template supports no game until a
port proves it.

## When this applies

- The community loads plugins with a script extender (its own launcher or loader DLL and a
  plugin folder), or with a proxy DLL placed next to the executable (for example
  `version.dll`, `winmm.dll` or `dinput8.dll`).
- There is no managed runtime or script VM that covers what the port needs. If there is,
  start with [Unity (Mono)](unity-mono.md) or [script VMs](script-vms.md) instead.

## Loader options and the order to try them

1. **The game's own plugin support**, if it has any.
2. **An established script extender** with a release for the exact game build, plus an
   address library or similar version-independent lookup where one exists.
3. **An established proxy loader** cited for this build.
4. **Your own bounded investigation** (static analysis, then a small runtime probe) only
   for a named missing mechanism ([bounded probes](../ENGINE_PLANNING.md#3-resolve-unknowns-with-bounded-probes)).

Never write your own injector or launcher as the player's entry.

## First read-only probe

- Record the executable path, version, store build and SHA-256
  ([survey](../ENGINE_PLANNING.md#1-survey-the-installation)) and pin them in
  `ports/<engine>/game-build.json`.
- Confirm 32-bit or 64-bit from the executable header, then build the plugin to match.
- A plugin that only logs on load: loader version, game build, and whether each pattern or
  address-library id it needs resolves. No hooks installed, no game writes.

## Known traps

- **Unknown builds.** Compare the executable hash or version with the pin at load. On a
  mismatch, install no hooks, log why and stay inert. Never guess.
- **Wrong architecture.** An x64 DLL never loads into an x86 game, and the reverse. Match
  the game, not the developer machine.
- **Hard-coded addresses.** Find functions by byte pattern or the address library, not
  raw addresses. An address belongs to one build until proven otherwise.
- **Offsets without evidence.** Record every version-dependent offset with the build, the
  tool and the observation that found it, so the next update can be rechecked.
- **Escaping exceptions.** Never let a C++ exception or crash escape a hook into game code.
  Catch at every hook boundary, log and fall back to the original behaviour.
- **Loader lock.** Do no waiting, thread joins or process starts in `DllMain`. Start work
  from the loader's documented callback instead
  ([lifecycle](../feature-recipes/PORT_RECIPES.md#plugin-lifecycle-and-shutdown)).
- **Proxy collisions.** Another mod may already use the same proxy DLL name. Check first;
  never overwrite it.

## Threading and input

- Call the game only on the game thread, through the extender's task queue or a qualified
  main-thread hook. `TurnRuntime` workers never call the game.
- For the composer, use the game's own UI or menu system where the extender exposes it.
  Restore controls on send, Esc, pause, loading, death and focus loss.

## Audio

The shared code writes a WAV; playing it on an NPC needs the game's own sound system.
Without a qualified call, helper or plugin playback is audible but not positional
([voice](../feature-recipes/PORT_RECIPES.md#voice-optional)).

## Packaging and updates

- Ship only your plugin DLL and its default config in the loader's plugin folder
  ([packaging](../feature-recipes/PORT_RECIPES.md#packaging)). Do not ship the extender or
  loader unless the user asked and its licence allows it.
- A game update can break an extender until it ships a matching release. Keep the pin,
  refuse the new build cleanly and recheck patterns and offsets before widening it.

## Checks

- The shared client builds for the game's architecture with no warnings.
- CI never needs game binaries. Steps that need them are skipped with a stated reason.
- Probe log shows the pin matched and every pattern resolved on the pinned build.
- [Installed startup acceptance](../ENGINE_PLANNING.md#installed-startup-acceptance) filled.
