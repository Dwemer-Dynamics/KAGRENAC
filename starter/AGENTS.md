# Agent Instructions

Example Mod lets players talk to the characters of Example Game. This repository holds the game's side (`client/`) and
the server (`server/`).

## Start Of Every Task

1. Read [PROJECT.md](PROJECT.md): what the mod should be, what is decided and what is proven.
2. Read the instructions of the part you change: [server/AGENTS.md](server/AGENTS.md) or
   [client/AGENTS.md](client/AGENTS.md).
3. Find the matching guide in the [documentation index](docs/README.md). Adding something small? There is probably a
   [recipe](docs/recipes.md).
4. Check `git status`. Keep changes that are not yours.

Building the mod for the first time? Follow [Getting Started](docs/getting-started.md) from the first unfinished stage in
PROJECT.md.

## How To Work

- Do what was asked, with the smallest complete change. No extra features, settings or clean-ups.
- Ask the user only when their answer changes the result. Otherwise choose, continue and say what you chose.
- **Game first.** Prove what the game and its loader can really do before writing plugin code. Mark everything else
  Unknown.
- Say what was tested and how. A build is not a game test. Audio that was made is not audio that was heard. An action that
  was requested is not an action that happened.
- The user starts the game and tells you what they saw.
- Update PROJECT.md and the guide next to the code in the same change.

## Rules For Everything

- **Client and server change together.** They share [one protocol](docs/protocol.md).
- **The game and the server may be on different computers.** Never limit a feature to `localhost`, and never write
  "only on this computer" in the dashboard. Who may reach the server is set in the web server.
- **Never block the game**, and never run code or commands that a model wrote.
- **Secrets stay private.** Never print, log, commit or paste a token, a key or `config.json`. The user enters keys on
  the dashboard.
- **Never touch the player's saves**, bypass anti-cheat, or start modded play on protected online servers.
- **Paid calls need a yes.** Use the test connectors for checks. Never add an automatic retry.
- **Menus and titles** capitalize each word: `Global Settings`. Names and settings keep their spelling.
- **Portraits** are rounded rectangles, never circles. Sizes are in [server/AGENTS.md](server/AGENTS.md#dashboard).
- **Top bar art** shows places from the game, made from real pictures of it, without people.
- **Text** is plain English in short sentences.

## Checks

```powershell
powershell -ExecutionPolicy Bypass -File tools\mod.ps1 check
```

This checks the server's code and builds the client. Run it before each commit. No single check should take longer than 10 minutes.
Do not add new test files unless the user asks. Never test on a database a player uses.

## Git

- Commit, push, deploy and publish only when the user asked for it. Asking for a finished feature includes the commit
  that a deploy needs.
- Stage the files you mean by name. Read the staged change before you commit.
- Never commit private configs, builds, `vendor/`, logs or game files.
- Never force-push, rewrite shared history or skip hooks.
