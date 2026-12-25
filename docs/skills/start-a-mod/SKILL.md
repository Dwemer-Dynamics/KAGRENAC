---
name: start-a-mod
description: Turn a brief into the mod's own independent repository, commit it and put it on GitHub. Use when the user wants a new mod from this template.
---

# Start a mod

The full route is [getting-started, New project](../../getting-started.md#new-project).
This is the order, with Git in plain words. Check tools first with the
[check-prerequisites](../check-prerequisites/SKILL.md) skill.

## Git in plain words

- A **commit** saves a named snapshot of the files on this PC.
- A **push** copies commits to GitHub, so they are backed up and can be shared.
- Stage files by name. Use `git add -A` only in a folder that holds nothing but this mod's
  own work, such as the fresh copy below.

## Steps

1. **Brief.** Get only the missing game, starting feature and mod name from the
   conversation.
2. **Create the copy.** From the KAGRENAC checkout run `project.ps1 new` with `-Destination`,
   `-Id`, `-Name` and what is known ([options](../../getting-started.md#new-project)).
   It makes a complete mod in CHIM 4's layout under its own name, notes the brief in the
   copy's `PROJECT.md` and runs `git init`. It commits nothing.
3. **Review and commit.** Work in the copy from now on and follow its `AGENTS.md`. Read
   `server/dwemer-mod.json` and `PROJECT.md`, then:
   `git add -A` and `git commit -m "Start <Name> from KAGRENAC"`.
4. **Own GitHub repository (when the user wants one).** The user creates an empty repository
   on GitHub, private is fine for now (publishing later needs it public). Then:

   ```powershell
   git remote add origin https://github.com/<owner>/<repo>.git
   git push -u origin HEAD
   ```

   Never point `origin` at the template. Add `project_url` to `server/dwemer-mod.json` once the
   mod has its own public repository.
5. **Continue there.** The copy's `docs/getting-started.md` leads through the server, the
   client, the language model, voice and the game plugin. Its commands are in `tools\mod.ps1`.

## Rules

- Never deploy the template or `starter/` themselves as a mod.
- Keys never go in the brief, commits or chat.
- Commit and push only with the user's authority. Never force-push.
