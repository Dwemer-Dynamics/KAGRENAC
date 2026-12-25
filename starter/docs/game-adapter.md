# Game Adapter

The client does networking, order, cancelling and memory reports. The plugin only tells it about the game. Write the
plugin in `client/ports/<engine>/`; [`console_game.h`](../client/src/console_game.h) is the shortest complete example.

```mermaid
flowchart LR
    Game[Game engine] <--> Plugin[Your plugin]
    Plugin <--> Runtime[DialogueRuntime]
    Runtime <--> Server
```

## 1. Implement `GameAdapter`

All of these run on the game thread.

| Method | Write This |
| --- | --- |
| `readContext()` | Who the player faces and what is going on: names, id, copy, facts, actions possible now |
| `gameTime()` | A number that only grows within a save, such as seconds played. Empty when the game has none, and in the main menu. |
| `isSameNpc()` | Is this still the same loaded copy? |
| `showSubtitle()` | Show who says what |
| `showMessage()` | A short note to the player |
| `playVoice()` | Play a WAV file at the NPC, without waiting |
| `isVoicePlaying()`, `stopVoice()` | Whether it still plays; stop it |

**Two different ids.** `npcId` is who the NPC is, the same in every save, because the memory hangs on it. `npcInstance` is
the loaded copy, such as its handle. If the game has no lasting id, say so in PROJECT.md; the NPC then forgets the player
between sessions.

**Facts** are short and true right now, such as `location: Market Square`. Leave out what you cannot read. Up to 40.

## 2. Use `DialogueRuntime`

```cpp
DialogueRuntime runtime(config, game);

runtime.setActionHandler("wave", [&](const GameContext& context) { game.wave(context.npcId); });
runtime.rpc().add("npc.snapshot", [&](const json& params) { /* return an RpcAnswer */ });
runtime.start();

// Every frame, on the game thread:
runtime.tick();

// The player pressed Enter:
if (runtime.say(text, "text")) {
    closeInput();
}

// A save is loaded and gameTime() gives its time:
runtime.beginSession();

// The game closes, but never from DllMain:
runtime.shutdown();
```

| Call | When |
| --- | --- |
| `say(text, "text")` | The player typed something |
| `say(text, "voice")` | The player spoke, and checked the text |
| `say(text, "event")` | An NPC should react to something |
| `gameEvent(text)` | Every NPC should know about something. Costs nothing. |
| `gameEvent(text, true)` | Only the NPC the player faces should know |
| `transcribe(wav, handler)` | Turn a recording into text |
| `cancel(message)` | The player wants quiet |
| `busy()` | Tells whether a reply, an event or a recording is on its way |

`say()` returns false when nothing was sent. Keep the player's text then.

## 3. What The Client Does For You

- One conversation at a time. Talking again ends the running reply.
- Lines come in order, each after the one before has ended.
- An NPC that leaves stops talking, and its actions do not run.
- Only actions with a handler run, at most one, with the last line.
- Voice files are deleted after playing.
- When the doorbell is gone, it asks for lines instead and connects again by itself.
- When the server is not there or too old, it says so at the start.
- After 120 seconds without a reply it gives up and tells the player.

## 4. Check It

- [ ] Talk, and see and hear the reply.
- [ ] Talk again in the middle of a reply.
- [ ] Walk away or unload the NPC while it talks.
- [ ] Load an older save. The NPC no longer knows what came later.
- [ ] Stop the server. The game keeps running and the mod says so.
- [ ] Close the game while a reply is on its way.
