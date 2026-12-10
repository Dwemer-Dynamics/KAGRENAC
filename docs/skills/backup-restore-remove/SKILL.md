---
name: backup-restore-remove
description: Back up, restore or remove a mod's server install made by project.ps1 deploy (Core-managed) or by hand. Use before risky changes, after a failed update, or when the user wants a mod gone.
---

# Back up, restore and remove

First find which kind of install it is. `project.ps1 deploy` installs through DwemerDistro
Core, which owns that install's folder, database and registry entry. A manual clone follows
[SETUP.md](../../../SETUP.md) sections 6 and 7 instead.

## Checkpoints are not backups

A checkpoint restores one session's dialogue and memory notes. A backup is for recovering the
install. Neither replaces a game save
([Checkpoints versus backups](../../../START_HERE.md#checkpoints-versus-backups)). Never copy,
edit or delete the user's game saves.

## Back up

- **Automatic:** every deploy of a new commit makes Core back up the private config and
  database first. The deploy output and its record under
  `%LOCALAPPDATA%\DwemerDynamics\Kagrenac\deploy\<id>` name the backup folder.
- **On demand (Core install):** `wsl -d <distro> -u root -- ddistro_custom_mod backup <id>`.
  Backups go to `/var/lib/dwemerdistro-custom-mods/backups/<id>/` (root only):
  `config.php` and a database dump.
- **Manual install:** `sudo bash scripts/backup.sh` in that install
  ([Back up and update](../../../SETUP.md#6-back-up-and-update)).
- **Dashboard:** **Control Panel > Backups** dumps the database only, without the config.

## Restore

Only with the user's go-ahead. Stop the game and any client first.

1. Check the dump in a new, disposable database and compare, as
   [SETUP.md section 6](../../../SETUP.md#6-back-up-and-update) shows. Leave the live one alone.
2. Restore it with `pg_restore --clean --if-exists` into the mod's own database,
   `custom_<id>` with `-` as `_` (a manual install uses its configured name). This overwrites
   that database.
3. For the config, compare the backed-up `config.php` with the live one first. Keep the
   live file's owner, group and mode
   ([runtime-permissions](../runtime-permissions/SKILL.md)).
4. Code is never moved back automatically. To undo a code change, commit a fix or a revert
   and deploy again; deploy only moves forward.

## Remove

- **Core install:** `wsl -d <distro> -u root -- ddistro_custom_mod unregister <id>`. It hides
  the mod and keeps its folder, private config and database. Adding the same repository
  again brings it back.
- Core has no command that deletes a mod's folder or database. **Never** `rm -rf` a
  Core-managed folder or drop its database by hand. If the user wants it fully gone, tell
  them what remains and stop.
- **Manual install only:** back up, then follow [SETUP.md, Remove](../../../SETUP.md#7-remove).
- Game side: remove the plugin the way its loader documents, and the private runtime folder
  and `config.json` under PROJECT.md Paths, only when the user asks.

## Rules

- Back up before every restore or removal, and say where the backup is.
- Never touch another mod's install, database or backups.
- Report what ran and what still exists afterwards.
