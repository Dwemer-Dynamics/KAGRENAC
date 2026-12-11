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
  fixes, new settings and new requirements.
- Leave out internal refactors, test changes and documentation-only changes unless they
  change what the player does.

## Write them

Write one flat list, with no headings, under a bold title line and `**Changelog:**`:

```
**MYMOD 1.2.0**

**Changelog:**
- Added Smart Wait. Wait at a location and have the AI roleplay what happens in between.
- Improved NPC travel between towns.
- Fixed NPCs forgetting profile edits after loading older saves.
```

Rules:

- One sentence per line. Start with Added, Improved, Fixed, Restored, Reworked or Removed,
  and end with a full stop.
- Order: new features, then improvements, then fixes.
- Group small related changes into one line. Aim for 5 to 20 lines.
- Describe what the player sees. A backend fix goes in only as the symptom the player had.
- Add "Disabled by default." when that is true.
- Credit outside contributors as `@handle` at the end of the line, using only a handle the
  pull request, commit or user supplied.
- When players must act (re-pair, new game version, a setting to check), add one
  `**Before you update:**` line above `**Changelog:**`.
- No pull request numbers, commit hashes, internal paths, keys or private names.
- Never call something tested in game unless the user confirmed it. Put test evidence in the
  manifest's `testing.summary`, not in the list; the release text is built from it.
- Keep the newest notes at the top of the mod's `CHANGELOG.md` under the version heading.

## Pick the version

Use `vMAJOR.MINOR.PATCH`:

- **PATCH** for fixes only.
- **MINOR** for new features that keep working with existing installs and paired games.
- **MAJOR** when players must do something: a protocol version bump, re-pairing, a new
  game version or a migration that cannot be undone.

Never reuse a version number, and never republish a version with different files.

## Before publishing

Show the notes and the version to the user. Publish only after they approve both.
