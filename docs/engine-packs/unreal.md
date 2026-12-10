# Unreal Engine family notes

Known traps for a port to a game built on Unreal Engine 4 or 5. These notes are a starting
point for recon, not evidence. Record what you actually find in your copy of
[ENGINE_PACK.md](ENGINE_PACK.md) and follow [Engine planning](../ENGINE_PLANNING.md). The
template supports no Unreal game until a port proves it.

## When this applies

- The install has `<Project>/Content/Paks/` holding `.pak` files, often with matching
  `.utoc` and `.ucas` files (IoStore).
- The executable is usually `<Project>/Binaries/Win64/<Project>-Win64-Shipping.exe`, with a
  small launcher executable at the install root.
- The executable's file properties or a log line often name the engine version. Check for
  your game; some titles hide it.

## Loader options and the order to try them

1. **The developer's official modkit, SDK or editor**, and the game's own mod folder or mod
   browser. This is the supported route; start here even if it looks limited.
2. **UE4SS**, only for a gap the official route cannot fill, written down with evidence.
   Pick the UE4SS release that matches the exact game build and engine version, and check
   its notes for your title. A release that worked before a game patch is not evidence now.
3. **A bounded native probe** ([native C++ loaders](native-cpp-loaders.md)) as a last resort.

Pin the game build and branch in `ports/<engine>/game-build.json`. Beta and modkit test
branches can run a different build from the default branch; record which one the port
targets and refuse the others.

## First read-only probe

- Record build id, branch, executable SHA-256 and engine version
  ([survey](../ENGINE_PLANNING.md#1-survey-the-installation)).
- List the pak and IoStore files and existing mods. Browse assets with a viewer that uses
  mappings for this exact build. Keep extracted files in a disposable folder, never the repo.
- If the game or modkit ships symbols (`.pdb`) or headers, read those before guessing names.
- If UE4SS is the chosen route, take its object dump into a disposable folder and find one
  live friendly NPC object, its class and the game-thread callback you will use.

## Known traps

- **IoStore packaging.** Newer builds load mods as a `.pak`, `.utoc` and `.ucas` set; a
  pak alone may be ignored. Naming and load-order rules differ by game. Check for your game.
- **Pak signatures.** Some games verify pak signatures. Other installed mods may already
  carry a bypass. Never remove theirs, never add a second one, and record what is present.
- **Proxy DLL collisions.** UE4SS and other injectors (overlays, frame tools) install as a
  proxy DLL such as `dxgi.dll` or `dwmapi.dll`. Two mods can want the same file name. Check
  before you copy; never overwrite another mod's proxy.
- **Blueprint file access.** A Blueprint-only mod usually cannot read files outside its
  pak, so it cannot read the private paired config. Plan a C++ or loader-side reader.
- **HTTP reachability.** The engine's HTTP module may be absent from the shipping build or
  unreachable from mod code. Prove it with a probe, or fall back to the shared WinHTTP code
  in a C++ mod or a hidden helper ([transport choice](ENGINE_PACK.md#transport-choice)).
- **Names are leads.** A class in an archive or dump is not a callable, safe API. Mappings
  and reflected names can change with every patch.
- **Anti-cheat.** Never bypass it. Use the game's offline mode where the modded game needs
  it ([automatic load and connect](../ENGINE_PLANNING.md#automatic-load-and-connect)).

## Threading and input

- Touch game objects only on the game thread. Workers own HTTP and hand results back.
- Objects can be garbage-collected between ticks. Hold weak references and recheck the NPC
  (`isSameNpc()`) before applying anything
  ([lifecycle](../feature-recipes/PORT_RECIPES.md#plugin-lifecycle-and-shutdown)).
- For the composer, look for a native text widget and an input mode that keeps keys from
  game controls. Restore the previous input mode on send, Esc, pause, loading and focus loss.

## Audio

Many Unreal games route sound through audio middleware, so a stock engine sound call may
not reach the game's mix. Playing a runtime WAV on an NPC may need a plugin or loader
support. Without a qualified route, helper audio is audible but not positional
([voice](../feature-recipes/PORT_RECIPES.md#voice-optional)).

## Packaging and updates

- Ship only your mod's files in the documented mod folder for your route
  ([packaging](../feature-recipes/PORT_RECIPES.md#packaging)). Do not ship UE4SS unless
  the user asked and its licence allows it; link to its release instead.
- A game update can replace the executable and invalidate mappings and loader signatures.
  On an unknown build, refuse to load cleanly and log why.

## Checks

- Build id, branch and hash match `game-build.json`; unknown builds are refused.
- Loader version recorded with the game build it was checked against.
- No other mod's proxy DLL or pak bypass changed by the install.
- [Installed startup acceptance](../ENGINE_PLANNING.md#installed-startup-acceptance) filled.
