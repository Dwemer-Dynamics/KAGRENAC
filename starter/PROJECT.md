# Example Mod: Project

One page for what the mod should be, what is decided and what is proven. Keep it short and true. Never put keys, tokens or
private addresses in it. An empty row means nobody decided it; it is not a permission.

## Brief

| Question | Answer |
| --- | --- |
| Game, version, mod tools |  |
| Starting feature |  |
| Mod name |  |
| Mod id | `example-mod` |
| Voice |  |
| Language model provider |  |
| DwemerDistro name |  |
| Card: description, author, artwork with source and license |  |

## Gameplay Design

[How to fill this in](docs/gameplay-design.md)

| Question | Answer |
| --- | --- |
| What the player gets to feel |  |
| Two to three minutes of play that show it |  |
| Who starts it: the player, the world, a companion, a reporter |  |
| What starts it, and its limits |  |
| Who takes part, who hears it |  |
| What can turn out differently, and why it matters |  |
| Actions, and what the player sees |  |
| What is remembered |  |
| What is missing, and the next test for it |  |

## Integration Plan

[How to fill this in](docs/game-integration.md). A fact names its source. Everything else is Unknown.

| Part | Plan | Fact With Source, Or Unknown |
| --- | --- | --- |
| Loading the plugin on a normal start |  |  |
| Player input |  |  |
| Who an NPC is, and when it is gone |  |  |
| Showing replies |  |  |
| Playing voice |  |  |
| What the NPC can know, and how fresh it is |  |  |
| Actions |  |  |
| Saves, pausing, no server |  |  |
| First small step, and when it counts as done |  |  |

## Stages

State: `not started`, `in progress`, `blocked`, `done` or `not wanted`. Stages 3 to 5 do not wait for stage 2.

| Stage | State: What; Next; Who |
| --- | --- |
| 1. Brief | not started |
| 2. Integration plan | not started |
| 3. Server in DwemerDistro | not started |
| 4. Language model | not started |
| 5. Voice | not started |
| 6a. Game plugin builds | not started |
| 6b. Plugin talks to the server | not started |
| 6c. First conversation in the game | not started |
| 6d. Each action works in the game | not started |
| 7. More | not started |

## Paths

| What | Where |
| --- | --- |
| Game plugin | `client/ports/<engine>/` |
| Client build | `%LOCALAPPDATA%\DwemerDynamics\Kagrenac\projects\example-mod\client` |
| Private client config | outside this repository |

## Decisions

| Date | Decision | Reason |
| --- | --- | --- |

## Evidence

Kinds: `source`, `build`, `test server`, `provider`, `user report`, `in game`.

| Date | Kind | What Ran | Result |
| --- | --- | --- | --- |
