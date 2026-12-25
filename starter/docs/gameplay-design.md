# Gameplay Design

An AI mod is fun when something in the game changes because of it, not just because a chat window answers. Fill in
**Gameplay Design** in [PROJECT.md](../PROJECT.md) before writing plugin code. A few words per row are enough.

## The Loop

1. **Feeling.** One sentence: "My companion has my back." "The people here have lives of their own."
2. **Two to three minutes of play.** What the player does, sees and hears, so that it can be repeated in a test.
3. **Who starts it.**

   | Mode | Who Starts | Built With |
   | --- | --- | --- |
   | Manual | The player talks | `say(text, "text")` |
   | Ambient | The world: one NPC remarks on an event | `say(text, "event")` |
   | Companion | The player, plus a few reactions | Both, and actions |
   | Reporter | The player asks for a report, or an event prompts one | Both, with facts from the game |

4. **What the NPC knows.** Only what the game can really tell, with its source. Old or missing values are left out.
5. **What is at stake.** What can turn out differently, and why the player cares.
6. **Actions.** Things the game can already do, with their conditions.
7. **What the player notices.** Text, voice, movement or a changed state.
8. **What is remembered.** What was heard and what the game reported. Never what a reply only claimed.

Start with one loop. Add the next thing after the first one works in the game.

Conversations between two NPCs are not built in. Do not fake them by sending one NPC's line as the player's: it writes a
false history. Record it as missing in PROJECT.md. Never swap the companion the user asked for with a narrator to be done faster.

## Who Decides

| Need | Use |
| --- | --- |
| A fixed rule, an emergency, fighting | The game or a plain rule. No model. |
| A clear command: a key, a button, a fixed phrase | The action itself. No model. |
| Words the player will read or hear | The language model |
| One of several actions while talking | The language model, from the actions offered right now |

Skip the model when the outcome is fixed, when one option is always right, or when nobody will notice.

## Talking To An NPC

Every mod has a text field in the game, drawn with the game's own means.

- It shows who will get the line: **To: Guide**.
- Enter sends, Esc closes. While it is open, the game gets no movement, camera or attack input.
- Input goes back to the game after sending, Esc, pausing, loading, death, when the NPC leaves, when the window loses
  focus, and when the mod stops.
- When `say()` returns false, keep the text. The player decides whether to send it again.
- Speech input only when the user asked for it: record while a key is held, put the text into the field, and let the player
  press Enter.
- Do not add quotas or waiting times to what the player says.

## Automatic Reactions

Start with one, and keep it small.

- The player always comes first. A new line from the player ends an automatic one.
- One reaction per event, with a pause between reactions. Example: 45 seconds, and 2 minutes for the same NPC.
- Do not react to old news. Drop events that are more than about 10 seconds old.
- A reply never triggers another reaction by itself.
- When it fails, nothing is said and the game goes on.

Record the values you chose under **Decisions**.

## Actions

- Check before acting: is this the same NPC, can it do this now, is the target still there?
- Only cancel orders the mod gave. The player's orders win.
- The mod *asked* for an action when the reply contains it. It *happened* when the game shows it. Report the difference.
