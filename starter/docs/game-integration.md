# Game Integration

Find out what the game allows before writing the plugin. Guessing here costs days later.

## Plan

1. **Look at the installation.** Edition, version, engine, 32 or 64 bit, loaders and mods already there, where saves are.
   Only read. Never copy, move or delete saves.
2. **Find a way for each part** in the **Integration Plan** table of [PROJECT.md](../PROJECT.md). Name the source: official
   documentation, an open-source mod, or a test you ran.
3. **Test what is unknown.** One small test per question, with a point where you stop. Write down the result.
4. **Choose the simplest route** in this order: the game's own mod support, an established loader for this version, a native
   plugin.
5. **Write the plan** in `client/ports/<engine>/PLAN.md`: the loader and its version, each part with its source, the build
   command, how to install and remove it, and the first small step.

Everything the player does stays inside the game. A separate window is the last resort and needs the user's yes.

## Tools

Get tools from their own pages, check their license, and do not copy them into this repository.

| Engine Or Job | Start With |
| --- | --- |
| Unreal | [UE4SS](https://github.com/UE4SS-RE/RE-UE4SS), [FModel](https://github.com/4sval/FModel) to look at files |
| Unity | [BepInEx](https://github.com/BepInEx/BepInEx), [MelonLoader](https://github.com/LavaGang/MelonLoader), [AssetRipper](https://github.com/AssetRipper/AssetRipper) to look at files |
| RE Engine | [REFramework](https://github.com/praydog/REFramework) |
| FromSoftware games | [me3](https://github.com/garyttierney/me3) |
| Native code without a loader | [Ghidra](https://github.com/NationalSecurityAgency/ghidra), [x64dbg](https://github.com/x64dbg/x64dbg) |

Installing a tool changes the user's PC. Say what it does and get a yes first.

A script or managed plugin (Lua, C#) can call the C++ library through a small DLL, or speak the [protocol](protocol.md)
itself. A plugin that speaks it itself must keep the same rules as `DialogueRuntime`.

## Loading And Connecting By Itself

After a one-time installation, the player starts DwemerDistro and the game. Nothing else.

- The game's own mod support or the loader starts the plugin on a normal launch. No terminal, no injector to run each time.
- The plugin reads its private `config.json` and connects. Without a server, the game starts and plays normally, and the
  mod says that it is not connected.
- Install no Windows services, startup entries or scheduled tasks.
- Avoid a helper process. If there is no other way, it belongs to one running game, has no window, ends with the game even
  after a crash, and reads the token only from the private file, never from its command line.
- Never bypass anti-cheat, and never start the modded game through a protected online path.

## When Is It Done?

The user starts the game. Fill in the **Evidence** table in PROJECT.md.

| Check | Done When |
| --- | --- |
| Start | The game was started the normal way, without extra commands |
| Connection | **Status** on the dashboard shows the game |
| Conversation | The user talked to the NPC shown in the field and got a fitting answer |
| Voice, if wanted | The user heard it. A WAV file is not enough. |
| Action, if wanted | The user saw it happen |
| Control | Movement and camera work again after talking, Esc, loading and an NPC leaving |
| No server | The game plays normally. Test it with a second config for an unused port. Do not stop DwemerDistro, other mods use it. |
| Again | All of it still works after closing and starting the game once more |

Report three things apart: the server is ready, the plugin builds, the loop was seen in the game.
