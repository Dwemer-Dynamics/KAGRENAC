---
name: runtime-permissions
description: File ownership, modes, locks, sudo and web exposure for a mod running in DwemerDistro. Use when adding runtime files, scripts or folders, or when fixing a permission error.
---

# Runtime permissions

In DwemerDistro, Core runs the mod's install and migrations as `dwemer` and serves it as
`www-data`. Core creates the mod's folder (`dwemer:www-data`, no world access) and database;
the mod must not change that set-up.

## Before you add a runtime file or folder

Write down, in the code comment or the pull request:

- who creates it, who reads it, who writes it, and who repairs it;
- its owner, group and mode.

## Rules

- Shared folders use one shared group, the setgid bit and no world access. A file the web
  server must rewrite may be owned by `www-data` with the checkout owner's group; this
  template's `scripts/install.sh` does that for private config (folder `2770`, files `660`).
- Never use `777`, world-writable files or recursive `chmod`/`chown` across the mod.
- Set the mode explicitly when you create a file. Never rely on the default umask; root's is
  often `0077`.
- Repair access before opening a file, and only on files you own. Never delete, replace or
  take over a lock another process holds.
- Commit executable scripts with mode `100755` (`git update-index --chmod=+x`). Never fix it
  with a `chmod` at run time.
- Sudo rules name exact commands and arguments, are installed with mode `0440` and checked
  with `visudo -c`. Never grant a shell. Prefer no sudo at all.
- Use the database role the distro gives the mod. Never create or alter roles in a migration.
- Keep `.git`, private config, source folders and private data out of the web root or denied.
  Confirm a 403 on every listener, not just one.
- Never write into another mod's or product's folder.
- The web root `/var/www/html` itself must not be group-writable (`dwemer:www-data 2755`).
  Core refuses to place a server folder in it otherwise. If it is `2775`, report it to the
  distro owner; do not change it from a mod.

## Check

- `stat` each new path: owner, group and mode match what you wrote down.
- Run an access probe as the real accounts, not as root, for example
  `sudo -u www-data test -r <file>` and `sudo -u dwemer test -w <file>`.
- Repeat with umask `0077` for anything root creates.
- `git ls-files -s scripts/` shows `100755` for executables.
- `curl` each private path on each listener and expect 403.
- Search the diff for `chmod -R`, `chown -R`, `777` and `NOPASSWD: ALL`.
