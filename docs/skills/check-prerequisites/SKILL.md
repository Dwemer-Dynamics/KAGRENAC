---
name: check-prerequisites
description: One ordered checklist of the tools a Windows PC needs to build a mod, with a check command for each and when it is needed. Use at the start of a new mod, on a fresh PC, or when a first commit, build or deploy fails.
---

# Check prerequisites

Check, do not install. Install something only when the user asks. A missing item blocks
only the stage that needs it; planning and research carry on. The full list is in
[getting-started, Before you start](../../getting-started.md#before-you-start).

`project.ps1 doctor` reports most of these in one read-only run. It never installs anything.

## Checklist, in order

1. **Git** (always). `git --version`.
2. **Git name and email** (before the first commit). `git config user.name` and
   `git config user.email`. A fresh PC has neither, so the first `git commit` fails. The user
   chooses the values; set them with `git config --global user.name "<name>"` and
   `git config --global user.email "<email>"`.
3. **GitHub account and GitHub CLI** (for your own online repository and for publishing).
   `gh --version`, then `gh auth status`. Publishing needs an authenticated GitHub CLI
   ([community publishing](../../PUBLISHING.md#publish-after-approval)). The user signs in
   with `gh auth login` themselves; never ask for a password or token in chat.
4. **Visual Studio 2022 with "Desktop development with C++"** (only for C++ ports and the
   console client). `doctor` prints `Visual Studio with C++ tools: <path>` when it is there.
   Script or managed ports use their own engine tools instead.
5. **WSL and DwemerDistro** (for deploy, pairing, provider tests and connected play).
   `wsl -l -v` lists the distros. Use the one the user names; ask if there are several.
   Never reinstall or replace it. If none exists, follow
   [Before you start](../../getting-started.md#before-you-start).
6. **Update Distro** (before the first deploy, even on a fresh install). The user runs it in
   the DwemerDistro launcher. Then check the helper, not the version label:
   `wsl -d <distro> -- ddistro_custom_mod --help` must list `setup-web --protect-project`,
   `setup-web --protect-root` and `update <id> [--expect-commit <sha>]`.
7. **Python** (only for some author tools). `py -3 --version`.
   - Content authoring needs Python 3.9 or later
     ([content authoring](../../CONTENT_AUTHORING.md)).
   - Packaging and publishing need Python 3.11 or later
     ([Build and review](../../PUBLISHING.md#build-and-review)). Players do not need it.
8. **The game's own mod tools or loader** (before port code). Qualify them for the exact game
   build with the [plan-game-integration](../plan-game-integration/SKILL.md) skill.

## Local voice and local models

PocketTTS, Parakeet and a local LLM run inside DwemerDistro and use disk space and, for
some models, a graphics card. These docs give no fixed numbers. Check what the DwemerDistro
launcher says for the service before installing it, and prefer a cloud LLM on a small PC.
Voice is optional; text always works without it.

## Record

- Write what is missing in [PROJECT.md](../../../PROJECT.md) as `blocked: <what>; <next
  action>; <who>` on the stage it blocks.
- Report which checks ran. A missing optional tool is not a failure.
