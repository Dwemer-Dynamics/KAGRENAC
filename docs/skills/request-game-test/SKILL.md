---
name: request-game-test
description: Hand the user a short, exact in-game test and turn their answer into evidence. Use whenever a probe, a slice, voice or an action can only be checked by playing the game.
---

# Request a game test

The user launches the game. Never launch it, attach to it, or copy or delete saves. Logs,
builds and WAV files never prove an in-game result. The guide is
[Engine planning, First-launch guide](../../ENGINE_PLANNING.md#first-launch-guide).

## Before asking

- The build is installed, the server is deployed and healthy, and the game side is paired.
- Say what is new since the last test, and which commit and build it is.
- If the user has a dedicated test machine, they may run the test there. Say which machine
  each result came from.

## What to hand the user

Keep it to one short message they can follow with the game open.

1. **Launch route.** The exact normal launch: the game's own entry, or the cited loader's
   documented (offline) entry ([automatic load and connect](../../ENGINE_PLANNING.md#automatic-load-and-connect)).
   No terminal command and no helper to start by hand.
2. **Loaded and connected.** What in-game status or message shows the mod loaded.
3. **Where to go.** Where the NPC is, and any mod-menu switch to turn on first.
4. **What to do.** The keys to open the composer, the exact line to type, Enter to send,
   Esc to close.
5. **One check per feature.** One numbered check per thing being tested: the reply, heard
   voice, the automatic trigger, and each action on its own.
6. **What to report back** for each check:
   - what they saw on screen and what they heard;
   - what happened in the game, in their own words;
   - the request id, if the game showed one;
   - anything odd: stuck controls, freezes, errors, a missing reply.

## After the answer

- Look up each request id on the dashboard's **Control Panel > Logs** or **Connector calls**
  to explain a failure ([Troubleshooting by request ID](../../../START_HERE.md#troubleshooting-by-request-id)).
- A check passes only on the user's own report of that check. "It works" does not verify
  each action. Unmentioned checks stay untested.
- Record each result as `user-reported` or `in-game` evidence in
  [PROJECT.md](../../../PROJECT.md), with the date, commit and build. See the
  [evidence-report](../evidence-report/SKILL.md) skill.
- On a failure, use the [debug-a-turn](../debug-a-turn/SKILL.md) skill before changing code.

## Rules

- Do not repeat a paid or long test only to refresh a report.
- Never ask the user to edit saves or run a protected online launch.
