---
name: build-port-skeleton
description: Lay out ports/<engine>/ with its plan, game pin, maintained mod.ps1 route and schema-2 build records, then configure and pair from a real build. Use when starting the game-side code for a new engine, after the integration plan is ready.
---

# Build the port skeleton

Start only after the [plan-game-integration](../plan-game-integration/SKILL.md) readiness
decision. The record formats are in [build records](../../PORT_BUILD_RECORDS.md); the
folder rules are in [ports/README.md](../../../ports/README.md).

## Layout of `ports/<engine>/`

`<engine>` is lowercase letters, digits and hyphens. Source only; nothing built or private.

| File | Holds |
|---|---|
| `PLAN.md` | Sources, probes, chosen architecture and evidence. `new -Engine` writes a short starter when none exists |
| `game-build.json` | The game pin: at least `sha256`, the accepted executable's SHA-256 in 64 lowercase hex characters |
| `mod.ps1` | The port's maintained route: `doctor` first, then its build and pairing steps |
| `README.md` | The options of `mod.ps1` |
| Port source | Plugin, scripts and any helper source |

## What `project.ps1 doctor` expects

For a native port project (`-Engine <folder>`, or the engine in PROJECT.md Paths), doctor
skips the console client and looks for `ports\<engine>\mod.ps1`:

- **Present:** it prints the next step,
  `powershell -ExecutionPolicy Bypass -File ports\<engine>\mod.ps1 doctor`, with options in
  `ports/<engine>/README.md`, then the port's build and pairing route.
- **Missing:** it warns that the port has no maintained route (`mod.ps1`).

## The route `mod.ps1` provides

1. `doctor`: read-only. Compares the installed game executable with `game-build.json`.
2. `build`: writes a new external folder `builds\<yyyyMMdd-HHmmss>` with a schema-2
   `build.json`. The folder name must equal its `build` value. Record `source_commit` and
   `source_dirty`; a dirty build gets a warning and is not for delivery.
3. `assemble` and `install`: stage the runtime folder with its schema-2 `runtime.json`, then
   install through the qualified loader once.
4. With a hidden helper only: `start` and `stop` as developer checks
   ([Script engines](../../feature-recipes/PORT_RECIPES.md#script-engines-and-an-external-helper)).

Builds and runtimes live outside the repository and every web root (PROJECT.md Paths).
A changed `game-build.json` needs a new build. Never change a pin to make an unknown version
pass.

## Configure and pair

- Conversation first: `configure -AllowedActions none` and `pair -AllowedActions none`.
  No `-Build` is needed.
- Actions later: `configure -AllowedActions <names> -Build <absolute builds\<time> folder>`.
  Only schema-2 records of this project's id are accepted.
- `pair -OutFile <runtime>\config.json` finds `runtime.json` beside it and checks every
  staged file before writing a new private config. It never overwrites a different pairing.

## Check

- Run the port's `doctor` and `build`, then `pair`. Stage 6a needs the build exit 0 with its
  `build.json`; 6b needs the staged runtime, the pair and a normal-launch load route
  ([PROJECT.md](../../../PROJECT.md)).
- A build record is not proof of gameplay. Each action stays a candidate until its own
  in-game check. See the [add-action](../add-action/SKILL.md) skill.
