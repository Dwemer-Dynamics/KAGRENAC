# Decisions: how new mods are built

In November 2026 this page planned to move the template to a layered, asynchronous design
like CHIM 4's. That design is now in [`starter/`](../starter/README.md), and every new mod
starts from it. The older base at the repository root was not converted: it stays on protocol 1
for the mods made from it.

| What | Where It Is Described |
|---|---|
| Server layers and the life of a reply | [Server](../starter/server/README.md), [its rules](../starter/server/AGENTS.md) |
| What game and server say to each other | [Protocol 2](../starter/docs/protocol.md) |
| What each game must supply | [Game adapter](../starter/docs/game-adapter.md) |
| Plugins, jobs, settings, pages | [Recipes](../starter/docs/recipes.md), [plugins](../starter/server/plugins/README.md) |

## Decisions

| Question | Decision | Reason |
|---|---|---|
| Convert the older base, or start new? | A separate `starter/`; the older base keeps its layout | Installed mods and the template's own install update in place, and no mod is forced to move |
| Who runs the doorbell (WebSocket)? | One process per mod, on an internal port that Core assigns. Core's web server passes the public address on to it. | One mod's trouble stays its own, and the game needs only one address, also from another PC |
| Which PHP? | 8.4 for new mods, 8.2 for the older base | Same version as CHIM 4 |
| Are Composer packages allowed? | Yes, a fixed small set close to CHIM 4's, installed by Core from the lock file | Known database, page and WebSocket code instead of our own copy of it |
| Who keeps background jobs running? | The mod's `setup.service_script`, started and stopped by Core | Core already had it |
| What about protocol 1? | It stays for existing mods. New mods speak version 2 only. | Two protocols in one new mod would double the work without a user |

## What was built differently from the draft

- The WebSocket is opened with the same token as the other calls. There is no ticket.
- Events that need no answer are part of version 2.
- A line that is not ready is unknown to the game (`404`), so nobody waits on it.
- An action carries only its name. The NPC that speaks the line does it.
- What the game observed is sent as flat, named facts.
- The server is one repository folder with the client, not a component of its own.

## Moving an older mod

There is no converter, and no need to move. Whoever wants the new design makes a new mod with
`project.ps1 new`, brings over the game plugin with the
[game adapter guide](../starter/docs/game-adapter.md), and enters characters and settings again.
