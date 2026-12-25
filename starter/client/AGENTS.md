# Agent Instructions For The Client

Read the [root instructions](../AGENTS.md) and [the game adapter guide](../docs/game-adapter.md) first.

## Rules

- **Never block the game.** The game thread only calls `DialogueRuntime`. Network and files run on its own threads.
- **Touch the engine only on the game thread:** in `GameAdapter`, action handlers and RPC handlers.
- **Never act for an NPC that left.** `isSameNpc()` must notice a reloaded or replaced copy.
- **Run only actions you registered.** The server sends names, never code, and the game decides whether it can be done.
- **Report what was heard, not what was sent.** `DialogueRuntime` does this; do not go around it.
- **Never repeat a request by yourself.** Tell the player and let them try again.
- **Keep the player's text** when `say()` returns false.
- **Never log or show the token.**
- **The server may be on another computer.** Use `server_url` as it is.
- `shutdown()` may wait for a running call. Never call it from `DllMain`.

## Code

- C++17. It must build for x64 and x86 without warnings.
- No new libraries unless asked. HTTP and WebSocket come with Windows; JSON is in `third_party/`.
- Every file starts with a comment about its purpose. Every public method has one too.
- Game-specific code goes in `ports/<engine>/`, never in `src/`.

## Before You Finish

```powershell
powershell -ExecutionPolicy Bypass -File client\scripts\build.ps1
```

After a change to the conversation itself, try the console program: talk, interrupt, `/cancel`, `/unload`, `/reload`.
A build is not a game test. Say which one you did.
