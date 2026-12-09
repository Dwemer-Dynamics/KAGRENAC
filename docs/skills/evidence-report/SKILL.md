---
name: evidence-report
description: Report what was built, checked and tested without overclaiming. Use at the end of every pass, in pull request descriptions and before telling the user something works.
---

# Evidence report

A build is not a deploy, and a deploy is not a game test. Report each level separately.
This expands rule 5 of [Start of every task](../../../AGENTS.md#start-of-every-task).

## Evidence levels

| Level | What proves it | What it does not prove |
|---|---|---|
| Source | The change is committed at a named commit | That it builds |
| Build | `project.ps1 check` or the port's build passed | That it runs |
| Fixture | Smoke checks or the console client in mock mode passed | A real provider or game |
| Provider | A real model, voice or speech call returned a real result | The game side |
| Installed | The installed files and hashes match the commit | That the game loads them |
| In game | A person saw the reply, heard the voice or watched the action | Other actions or games |

## Rules

- Name the level for every claim. "It works" is not a result.
- Only the user can confirm in-game results. Logs and WAV files are not in-game proof.
- Each action is verified on its own. One working action does not verify another.
- Say plainly what did not run and why: no provider key, service not running, no game test.

## End-of-pass report

Use the list in the [agent playbook](../../agent-playbook.md#end-of-pass-report), then update
[PROJECT.md](../../../PROJECT.md).
