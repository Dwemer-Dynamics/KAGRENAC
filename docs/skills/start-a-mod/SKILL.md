---
name: start-a-mod
description: Turn a brief into the mod's own independent repository, commit it, put it on GitHub and deploy it for the first time. Use when the user wants a new mod from this template.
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
   conversation. Write them in the Brief of [PROJECT.md](../../../PROJECT.md) (stage 1).
2. **Create the copy.** From the template checkout run `project.ps1 new` with `-Destination`,
   `-Id`, `-Name` and what is known (`-Game`, `-Feature`, `-Engine`, `-Voice`, `-WslDistro`).
   The destination must be a new folder on a local disk, outside every checkout and web root.
   `new` copies committed template files only, sets the mod's own id, name and
   `server_folder`, fills PROJECT.md and runs `git init`. It commits nothing. The copy has
   CHIM 4's layout: the server, docs and tools in `server/`, the client and ports in `client/`.
3. **Review and commit.** Work in the copy from now on. Read `server/dwemer-mod.json` and
   `server/PROJECT.md`, then:
   `git add -A` and `git commit -m "Start <Name> from KAGRENAC"`.
4. **Own GitHub repository (when the user wants one).** The user creates an empty repository
   on GitHub, private is fine for now (publishing later needs it public). Then:

   ```powershell
   git remote add origin https://github.com/<owner>/<repo>.git
   git push -u origin HEAD
   ```

   Never point `origin` at the template. Add `project_url` to `dwemer-mod.json` once the
   mod has its own public repository.
5. **Doctor.** `project.ps1 doctor -WslDistro <distro>`. It only reads. A WARN or SKIP
   about something the mod needs still needs action; one about an optional service the user
   did not choose can be ignored. Exit 0 does not mean ready.
6. **Deploy.** `project.ps1 deploy -WslDistro <distro>`. It installs the committed HEAD at
   `/var/www/html/<Name>Server` (see [Server folder](../../getting-started.md#server-folder)).
   Uncommitted or untracked files stop it, so commit first.

Then configure and pair with the [deploy-and-pair](../deploy-and-pair/SKILL.md) skill.

## PROJECT.md stages

- Stage 1 is `done` when the Brief has the game, starting feature and mod name.
- Stage 3 is `done` only when deploy reported the commit deployed, health ok and HTTP 403
  on the protected paths. Doctor output alone does not count.
- Stage 2 (integration plan) runs alongside; use the
  [plan-game-integration](../plan-game-integration/SKILL.md) skill.
- Fill the Gameplay design rows from the conversation before port code
  ([Gameplay design](../../GAMEPLAY_DESIGN.md)).

## Rules

- Never deploy the template's own `example-server` id as a new mod; deploy refuses it.
- Keys never go in the brief, commits or chat.
- Commit and push only with the user's authority. Never force-push.
