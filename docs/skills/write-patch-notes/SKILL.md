---
name: write-patch-notes
description: Write player-facing patch notes and pick the release version before publishing a mod release. Use when preparing a release, or when the user asks what changed since the last one.
---

# Write patch notes

Players read patch notes to decide whether to update and what to try. Write for them, not
for developers. Publishing itself follows the [publish-release](../publish-release/SKILL.md)
skill.

## Collect what changed

- Start from the last release tag: `git log --oneline <last-tag>..HEAD` and the pull
  requests merged since then.
- Keep only what a player or server owner can notice: new features, changed behaviour,
  fixes, new settings, new requirements and known problems.
- Leave out internal refactors, test changes and documentation-only changes unless they
  change what the player does.

## Write them

Group under these headings, and leave out empty ones:

- **New**
- **Changed**
- **Fixed**
- **Before you update** (new requirements, settings to check, a re-pair, a game version)
- **Known issues**

Rules:

- One short, plain sentence per item, describing what the player sees.
- Say how each item was checked: "tested in game", or "not yet tested in game". Never call
  something tested in game unless the user confirmed it.
- No pull request numbers, commit hashes, internal paths, keys or private names.
- Keep the newest notes at the top of the mod's `CHANGELOG.md` under the version heading,
  and keep the manifest's `testing.summary` honest; the release text is built from it.

## Pick the version

Use `vMAJOR.MINOR.PATCH`:

- **PATCH** for fixes only.
- **MINOR** for new features that keep working with existing installs and paired games.
- **MAJOR** when players must do something: a protocol version bump, re-pairing, a new
  game version or a migration that cannot be undone.

Never reuse a version number, and never republish a version with different files.

## Before publishing

Show the notes and the version to the user. Publish only after they approve both.
