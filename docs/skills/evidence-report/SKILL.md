---
name: evidence-report
description: Report what was built, deployed, checked and tested without overclaiming. Use at the end of every pass, in pull request descriptions and before telling the user something works.
---

# Evidence report

A build is not a deploy, and a deploy is not a game test. This expands rule 5 of
[Start of every task](../../../AGENTS.md#start-of-every-task).

## Results

Report these three separately. Each one needs its own evidence.

- **Server-ready:** deployed, healthy and paired.
- **Port-built:** the game side builds and installs through the qualified loader.
- **Gameplay-verified:** the user saw and heard it work in the game.

## Evidence kinds

These are the six kinds AGENTS.md and PROJECT.md use.

| Kind | What proves it | What it does not prove |
|---|---|---|
| Source | The change is committed at a named commit | That it builds |
| Build | The repository's checks or build passed; for a deploy, the installed files match the named commit and health passed | That the game loads them |
| Fixture | Smoke checks, tests or a console client in mock mode passed; migrations ran on a fresh and an upgraded copy | A real provider, real user data or the game |
| Provider | A real model, voice or speech call returned a real result | The game side |
| User-reported | The user says what they saw, in their words | Anything they did not mention |
| In-game | The user confirmed the reply, the heard voice or the action in the game | Other actions or games |

## Rules

- Name the level for every claim. "It works" is not a result.
- Logs and WAV files are not in-game proof. Voice counts only when a person heard it.
- Each action is verified on its own. One working action does not verify another.
- Speed claims need timings measured before and after.
- Say plainly what did not run and why: no provider key, service not running, no game test.

## End-of-pass report

Use the list in the [agent playbook](../../agent-playbook.md#end-of-pass-report), then update
[PROJECT.md](../../../PROJECT.md).
