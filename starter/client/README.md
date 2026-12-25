# Example Mod Client

The game's side: sends what the player says, shows and plays the answers, and runs actions. It is a small C++17 library
for Windows without extra files to install, plus a console program that pretends to be a game.

## Build

Needs Visual Studio 2022 with **Desktop development with C++**.

```powershell
powershell -ExecutionPolicy Bypass -File client\scripts\build.ps1
```

This builds 64-bit and 32-bit versions outside the source folder. The last lines show where.

## Try It Without A Game

Put the private `config.json` next to `ExampleModClient.exe` ([how to get it](../docs/getting-started.md#4-connect-the-client)),
then:

```powershell
.\ExampleModClient.exe --health
.\ExampleModClient.exe --say "Hello"
.\ExampleModClient.exe
```

The last one is a small chat. Its commands:

| Command | Does |
| --- | --- |
| `/npc guide`, `/npc scout` | Turn to another NPC |
| `/cancel` | Stop the reply |
| `/unload`, `/load` | The NPC leaves or returns |
| `/reload` | A save was loaded |
| `/event <text>` | Something happened; no answer |
| `/react <text>` | Something happened; the NPC reacts |
| `/transcribe <file.wav>` | Turn a recording into text |
| `/quit` | End |

`wave` works once it is an **Allowed Action** in the dashboard's Global Settings.

## Settings

`config.json` overrides `config.default.json`.

| Name | Holds |
| --- | --- |
| `server_url` | The server's folder as this PC reaches it. Another PC, a VM or WSL all work. |
| `token` | The server's secret. Never share or commit this file. |
| `doorbell_url` | Normally empty. Only for a server without the web proxy. |
| `timeout_seconds` | How long each step of a call may take: connecting, sending and waiting for the answer |

## Files

| File | Does |
| --- | --- |
| `src/game_adapter.h` | **The part you write**: what the client needs from your game |
| `src/dialogue_runtime` | The whole life of a conversation. Your plugin calls this. |
| `src/ai_client` | The HTTP calls |
| `src/doorbell` | The WebSocket |
| `src/rpc_dispatcher` | Answers the server's questions on the game thread |
| `src/config`, `src/win_http.h`, `src/work_queue.h` | Settings and small helpers |
| `src/console_game.h`, `src/main.cpp` | The pretend game |
| `ports/` | [Your game's plugin](ports/README.md) |

Next: [connect your game](../docs/game-adapter.md).
