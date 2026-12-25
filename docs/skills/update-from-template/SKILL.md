---
name: update-from-template
description: Bring wanted changes from the KAGRENAC template into an existing mod by comparing and adapting them by hand. Use when the user asks to update the mod from the template or to take a specific template fix.
---

# Update from the template

A mod made from KAGRENAC has its own unrelated
Git history. There is no automatic upstream. Template changes are compared and adapted by
hand ([MAKE_IT_YOURS.md](../../../MAKE_IT_YOURS.md)). `scripts/update.sh` is something else:
it updates an installed copy of the mod itself.

Which part of the template to compare with depends on the mod:

| The mod has | Compare with |
|---|---|
| `tools/mod.ps1`, protocol 2 | `starter/`. The mod's own names stand where `starter/` says `Example Mod`, `example-mod` and so on. |
| `scripts/project.ps1`, protocol 1 | The rest of the template |

## Steps

1. **Start clean.** Commit or set aside the mod's own work. Make a working branch.
2. **Add the template as a second remote** (once) and fetch it:

   ```powershell
   git remote add template https://github.com/Dwemer-Dynamics/Kagrenac.git
   git fetch template
   ```

   Never change `origin`, and never push to `template`.
3. **Find the starting point.** PROJECT.md Decisions records the template commit the mod
   started from (`Started from KAGRENAC AI Mod Maker commit <short>`).
4. **See what the template changed since then:**

   ```powershell
   git diff --stat <start commit> template/main
   git diff <start commit> template/main -- <path>
   ```

5. **Pick only what the user wants.** Read each change and say what it does.
6. **Adapt by hand.** Edit the mod's files to take the change. Keep the mod's own id, name,
   `server_folder`, PROJECT.md, ports, branding, prompts and settings.
7. **Check and commit.** Run the checks of the mod's own `AGENTS.md`.
   Commit with a message naming the template commit you took it from. Record that commit in
   PROJECT.md Decisions as the new comparison point.
8. **Deploy** only when the user asks, with the [deploy-and-pair](../deploy-and-pair/SKILL.md)
   skill.

## Never

- Never overwrite the mod's files with the template's, copy the whole template over the mod,
  or merge unrelated histories.
- Never `git reset --hard`, `git clean` or force-push.
- A schema change from the template arrives as a new migration file. Add it under its own
  name (in a protocol 1 mod, append it to `SCHEMA_MIGRATIONS` too); never edit a migration the mod already applied
  ([add-migration](../add-migration/SKILL.md)).
- A protocol change needs the server and the game client updated together.
