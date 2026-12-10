---
name: test-a-change
description: Test a change from the cheapest check to the real game, safely, including how to test inside DwemerDistro without touching the user's live install. Use before saying any change works, and when planning how to check it.
---

# Test a change

Climb this ladder from the top. Stop at the level that proves what you claim, and report
each level with the [evidence-report](../evidence-report/SKILL.md) skill. Use existing checks
first; do not add new test files unless the user asks. Every level keeps to the
[testing budget](../../../AGENTS.md#testing-budget-and-shared-test-resources).

## 1. Static checks (Windows, seconds)

- `project.ps1 check`: PHP lint, shell syntax and the client build.
- Or by hand: `php -l` on changed PHP files, `bash -n` on changed shell scripts, and the
  build for each architecture the mod ships.

## 2. Pull request checks (GitHub, automatic)

`.github/workflows/checks.yml` runs on every pull request: PHP lint, shell syntax,
migrations twice against a throwaway PostgreSQL, the mock smoke checks with cancellation,
and the Windows client build. A red check blocks the claim; read its log. It never uses
real providers, the user's distro or the game.

## 3. Mock install (DwemerDistro, minutes)

- Configure mock mode (`project.ps1 configure -LlmProvider mock -Tts off`), deploy, then run
  `bash scripts/smoke.sh` as the app user inside the distro.
- For cancellation, set `mock_delay_seconds` to 2 or more and run
  `SMOKE_STALE=1 bash scripts/smoke.sh`.
- Schema changes: migrate a disposable database twice, and an upgraded copy; see the
  [add-migration](../add-migration/SKILL.md) skill.

## 4. Separate copy or scratch distro (for risky changes)

- Never test against the live database or the user's own install. Use a
  [separate copy with its own database](../../../SETUP.md#a-separate-copy-with-its-own-database).
- For anything that needs root, changes system files or could break the distro, use a
  scratch copy of a distro (`wsl --export` then `wsl --import` under a new name), only with
  the user's go-ahead. Remove it afterwards with the user's go-ahead.
- WSL distros share `localhost` ports. A second distro cannot use port 5432, 19000 or any
  port the main distro already listens on; pick free ports for test services.

## 5. Real provider (with authority, costs money)

Only with a provider the user chose and authorised for this test. Use the dashboard send
test or `configure -TestProviders`. One call proves the connection, not every feature.

## 6. In the game

The user runs it. Hand over with the [request-game-test](../request-game-test/SKILL.md)
skill. Logs, fixtures and WAV files are not in-game proof.

## Working inside WSL from Windows

- Put anything longer than one simple command in a script file and run
  `wsl -d <distro> -u <user> -- bash /mnt/c/.../script.sh`. Inline commands get their quotes,
  `$` and `*` rewritten by PowerShell or Git Bash before WSL sees them.
- Run as the account the code runs as (`dwemer` for the app, `www-data` for web checks).
  Use root only for read-only checks that need it, such as the PHP preflight.
- Read-only checks first. Never `wsl --shutdown`, restart Apache or PostgreSQL, or change
  another product's files without the user's go-ahead.
- Name the distro every time (`-d <distro>`). Never rely on the default distro.

## Report

For each level: the exact command, the result, and what it does not prove.
