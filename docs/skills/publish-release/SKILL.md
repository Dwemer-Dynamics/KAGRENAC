---
name: publish-release
description: Package a finished mod as reviewed server and client ZIPs and publish it to the mod's own public GitHub repository for players. Use when the user asks to prepare, package, release or share the mod.
---

# Publish a release

Follow [community publishing](../../PUBLISHING.md). This is the order and the gates.
Publishing is never implied: it needs the user's explicit go-ahead for this repository and
this release.

## Before you start

- Python 3.11 or later (`py -3 --version`) and an authenticated GitHub CLI
  (`gh auth status`). See [check-prerequisites](../check-prerequisites/SKILL.md).
- The mod's own **public** GitHub repository, with the release commit already pushed. The
  tool refuses a private repository and never changes its visibility.
- A qualified client build in a folder outside the repository.
- Run **Update Distro**; players need a launcher with the community browser.
- Patch notes and the version are written and approved by the user. See
  [write-patch-notes](../write-patch-notes/SKILL.md).

## Steps

1. **One manifest.** Fill `dwemer-mod.json` once: `schema_version: 2`, `game`,
   `distribution` (server and client `include`/`exclude`), `project_url`, optional
   `features` and `testing`, and the card identity
   ([One authored manifest](../../PUBLISHING.md#one-authored-manifest)). Commit it.
2. **Package.**

   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts/project.ps1 package `
     -ClientDirectory <client build folder> -ReleaseVersion v1.0.0 `
     -ReleaseDirectory <new release folder outside the repository>
   ```

   It writes `<id>-server.zip`, `<id>-client.zip` and `kagrenac-release.json` from the
   committed source.
3. **Review include and exclude.** Read both ZIP file lists. No keys, paired `config.json`,
   logs, databases, backups, memory exports, voice samples or third-party art the mod may not
   share. Required config template, migrations, health, artwork and licences must be in.
4. **Test the package.** Migrations and health of the packaged server, and the packaged
   client. These are fixture checks, not gameplay proof.
5. **Ask for authorization.** Show the user the version, the repository and the file lists.
   Wait for a clear yes.
6. **Publish.**

   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts/project.ps1 publish `
     -ReleaseDirectory <release folder> -ConfirmPublish <owner>/<repo>
   ```

   It creates the release, publishes it and adds the topic `kagrenac-mod`. Never republish a
   version with different files.

## How players install and pair

Players use **Mods > Custom mods > Browse mods > Install server** in the launcher, then
**Download mod release** for the game plugin. They install the plugin with the game's own
loader and pair it as the mod's documentation says
([How players install it](../../PUBLISHING.md#how-players-install-it)). The launcher does not
install or pair game files, so the mod's README must cover both.

## Rules

- Say only what the evidence shows in `features` and `testing`. A fixture is not heard voice
  or gameplay.
- Report the release URL and tag. See the [evidence-report](../evidence-report/SKILL.md) skill.
