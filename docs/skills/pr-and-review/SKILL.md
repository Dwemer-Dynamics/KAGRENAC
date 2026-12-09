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
- Start a branch from the latest base branch. Do not base it on another unmerged pull
  request branch.

## Keep it reviewable

- One behaviour per pull request. Around 1,500 changed lines is a sign to split. Do not split
  a change that would be broken in between.
- No formatting sweeps, file moves or cleanup mixed into a feature.
- Never commit generated or private files: builds, DLLs, archives, logs, caches, databases,
  `config/config.php`, client `config.json`, keys, voice samples or OS metadata files.

## Review your own diff

1. Run [Checks before finishing](../../../AGENTS.md#checks-before-finishing).
2. Read the whole diff in a separate pass, as a reviewer would. Use the
   [code-style](../code-style/SKILL.md) checks.
3. Fix what you find and rerun the checks.
4. After any merge or rebase, lint every touched file again (`php -l`) and load the main
   pages and endpoints. Merges often drop an import or duplicate a function.

## Commit and open the pull request

- Stage files by name. Do not use `git add -A` in a folder with other work.
- Search the staged diff for keys, tokens, personal paths and debug logging.
- Write a short commit message that says what changed in plain English.
- Open the pull request as a draft. Never merge, force-push or publish unless the user asks.
- In the description: what changed, why, the exact checks that ran, and what was not
  tested. See the [evidence-report](../evidence-report/SKILL.md) skill.
