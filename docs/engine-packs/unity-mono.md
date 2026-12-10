# Unity (Mono) family notes

Known traps for a port to a Unity game that runs on Mono. These notes are a starting point
for recon, not evidence. Record what you find in your copy of [ENGINE_PACK.md](ENGINE_PACK.md)
and follow [Engine planning](../ENGINE_PLANNING.md). The template supports no Unity game until
a port proves it.

## When this applies

- The install has `UnityPlayer.dll` and a `<Game>_Data/` folder.
- **Mono:** `<Game>_Data/Managed/Assembly-CSharp.dll` exists, with a `Mono` or
  `MonoBleedingEdge` folder. These notes cover this case.
- **IL2CPP:** `GameAssembly.dll` and `<Game>_Data/il2cpp_data/` exist instead. See
  [IL2CPP](#il2cpp-games) below; it is a different route.

## Loader options and the order to try them

1. **The game's own mod loader or module system**, when it has one.
2. **BepInEx** (or MelonLoader) in the variant for Mono and the game's architecture, with
   Harmony for patches. Choose one loader; do not stack two.

Record the loader release and the game build it was checked against in
`ports/<engine>/game-build.json` and the plan.

## First read-only probe

- A plugin that only logs: Unity version, game version, loaded assemblies, and whether the
  classes and methods you plan to patch exist. No patches, no game writes.
- Read the game's assemblies with an IL decompiler on your machine. Never commit decompiled
  code or game DLLs.
- Find the .NET target the game runs (often an old .NET Framework profile such as net472,
  check for your game) and build against exactly that.

## Known traps

- **Wrong framework.** A plugin built for a newer .NET fails at load with missing type or
  method errors. Target the game's framework and reference the game's own assemblies.
- **Global settings of shared libraries.** Never change process-wide defaults that the
  game and other mods share, such as Json.NET `JsonConvert.DefaultSettings`. Create local
  serializer settings and instances instead. Do not ship a second copy of a library the
  game already loads.
- **Harmony ids.** Use a unique Harmony id for your mod. Only ever unpatch your own id.
- **Locked DLL.** The plugin DLL cannot be replaced while the game runs. An updater stages
  the new file and swaps it on the next start; it never asks the player to kill the game.
- **Exceptions in patches.** Catch every exception inside a prefix or postfix, log it once
  and let the original method run. An escaped exception can break the game's own code.
- **Optional hooks.** Contain failure of optional features (for example an audio patch).
  If a target method is missing after an update, disable that feature, log why and keep
  conversation working.

## Threading and input

- Unity APIs are main-thread only. Workers own HTTP and put results on a thread-safe queue
  that an `Update` callback drains ([lifecycle](../feature-recipes/PORT_RECIPES.md#plugin-lifecycle-and-shutdown)).
- Watch `async`/`await`: a continuation may resume off the main thread. Check before any
  Unity call.
- Games use different input systems (the legacy input manager, the newer Input System or a
  third-party one). Find which one blocks game controls while the composer is open, and
  restore it on send, Esc, pause, loading and focus loss. Check for your game.

## Audio

A WAV can become an `AudioClip` on the main thread and play from an `AudioSource` on the
NPC, which gives positional voice. If the game routes sound through audio middleware,
check that the clip reaches the mix and respects the game's volume settings
([voice](../feature-recipes/PORT_RECIPES.md#voice-optional)).

## Packaging and updates

- Ship your plugin in its own folder under the loader's plugin folder. Do not bundle the
  loader unless the user asked and its licence allows it
  ([packaging](../feature-recipes/PORT_RECIPES.md#packaging)).
- Game updates can rename or remove patch targets. Check them at startup and refuse the
  affected feature cleanly.

## IL2CPP games

IL2CPP compiles game code to native code. There are no managed game assemblies to
reference, loaders need their IL2CPP variant and generated interop assemblies, and some
patches behave differently. Treat it as a separate route and plan it again from the
[survey](../ENGINE_PLANNING.md#1-survey-the-installation).

## Checks

- Plugin builds against the game's framework with no warnings.
- Probe log shows every patch target found on the pinned build.
- No shared library default changed (search the code for global setters).
- [Installed startup acceptance](../ENGINE_PLANNING.md#installed-startup-acceptance) filled.
