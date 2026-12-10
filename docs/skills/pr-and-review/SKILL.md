---
name: pr-and-review
description: Commit, review and open a pull request for a mod change. Use before committing, before opening or updating a pull request, and when reviewing a diff.
---

# Pull requests and review

[CONTRIBUTING.md](../../../CONTRIBUTING.md) has the validation and description rules. This is
the order to follow.

## Before you build

- Do only what the user asked. Ask the user before adding optional providers, settings or
  features; they are often cut later.
- If the repository has a remote, search its open pull requests and recent commits for the
  same area. Do not duplicate work in progress.
- Branch from the latest version of the repository's pull request target (often `unstable`;
  `main` in this template). Do not base it on another unmerged pull request branch.

## Keep it reviewable

- One behaviour per pull request. Around 1,500 changed lines is a sign to split. Do not split
  a change that would be broken in between; if you keep it whole, state its size and why.
- No formatting sweeps, file moves or cleanup mixed into a feature.
- Never commit generated or private files: builds, DLLs, archives, logs, caches, databases,
  private config, client `config.json`, keys, voice samples or OS metadata files.
- When one feature spans a server and a game repository, open a pull request in each, link
  them to each other and say which must land first.

## Review your own diff

1. Run the repository's checks. In this template:
   [Checks before finishing](../../../AGENTS.md#checks-before-finishing). Also run the
   repository's existing tests for the area you touched. Add new tests only when the
   repository or the user requires them.
2. Read the whole diff in a separate pass, as a reviewer would. Use the
   [code-style](../code-style/SKILL.md) and [languages](../languages/SKILL.md) checks.
3. Fix what you find and rerun the checks.
4. After any merge or rebase, lint every touched file again and load the main pages and
   endpoints. Merges often drop an import, duplicate a function or reorder migrations.

## Commit and open the pull request

- Stage files by name. Do not use `git add -A` in a folder with other work.
- Search the staged diff for keys, tokens, personal paths and debug logging.
- Write a short commit message that says what changed in plain English.
- Open the pull request as a draft. Never merge, force-push or publish unless the user asks.
- Fill in the description template GitHub shows (`.github/pull_request_template.md`):
  summary, change, checks run with their evidence kind, not tested, linked pull requests
  and size. Add a standards check (rules checked and any justified exceptions). See the
  [evidence-report](../evidence-report/SKILL.md) skill.
- Wait for the pull request checks to pass, and read the log of any that fail. See the
  [test-a-change](../test-a-change/SKILL.md) skill.
- Review findings are evidence about one change, not new permanent rules.
