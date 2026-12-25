---
name: background-services
description: Add a background process that runs inside DwemerDistro and starts with it, safely. Use only when the user has explicitly asked for a background service; never add one by default.
---

# Background services

A mod made from `starter/` already has its services in `server/bin/services.sh`; add a job
there with its own recipe. This page is for the older base.

By default such a mod has no background service, worker, queue, watcher or startup task
([AGENTS.md](../../../AGENTS.md#keep-it-simple)). `project.ps1` never starts one. Use this
skill only after the user asked for one. Record the request and why in PROJECT.md
Decisions. This is about the WSL side only; a game-side helper follows
[automatic load and connect](../../ENGINE_PLANNING.md#automatic-load-and-connect).

## How DwemerDistro starts things

- There is no systemd. Keep it off; do not enable it in `/etc/wsl.conf`.
- Declare one tracked script in the manifest, `"setup": { ..., "service_script":
  "scripts/service.sh" }`, that takes `start`, `stop` and `status`. Keep it in `scripts/`,
  which Core's web protection denies.
- Core runs it as `dwemer`, never root, from the mod folder, with a 60-second limit:
  `start` when the distro starts and after an install or update passes its health check,
  `stop` before an update changes code and on unregister. `start` must launch the worker in
  the background and return at once.
- Its output goes to `/var/log/dwemerdistro-custom-mods/<id>.log`. To run it by hand, use
  `sudo ddistro_custom_mod start-services <id>` or `stop-services <id>`.
- This needs a Core with `start-services` (run **Update Distro**). Never edit
  `/etc/wsl.conf`'s `[boot]` line or Core's start scripts instead: that is hand-editing the
  distro, and Core's OS maintenance refuses to run while the boot line starts anything else.

## Rules for the service

- Use absolute paths for every executable and file; the boot command has no useful `PATH`.
- Run as an unprivileged account (normally `dwemer`), never as root. Follow the
  [runtime-permissions](../runtime-permissions/SKILL.md) skill for files, modes and locks.
- At start, wait with a time limit for PostgreSQL and then for the mod's own `health.php`
  to answer ok. The distro's own start restarts Apache and PostgreSQL, so reconnect after a
  database restart instead of exiting.
- Listen on loopback (`127.0.0.1`) only. Never open a port to the network.
- One instance only: a pidfile or lock, checked at start. `stop` stops only that process and
  waits until it has exited. Never kill by name.
- Logs go to a file the service owns, outside the web root, with a size limit. Never log
  keys, prompts, transcripts, audio or provider bodies.
- No automatic retries of paid calls.

## Updates

`project.ps1 deploy` updates through Core, which runs `stop` before the code changes and
`start` after health passes. `stop` must wait until the worker has exited: a worker left
running can hold old code or files the update changes.

## Check

- `start`, `status`, `stop`, then `start` twice: still one instance.
- Stop PostgreSQL briefly: the service waits or reports, and recovers.
- `sudo ddistro_custom_mod stop-services <id>` then `start-services <id>`: both report OK and
  the log shows each run.
- Real restart: `wsl --shutdown`, then start the distro the usual way, and confirm the
  service comes up by itself. Only with the user's go-ahead, because it stops every WSL
  program.
- `ss -ltnp` shows its port only on `127.0.0.1`.
- Report each check separately; a service that started once is not a restart test.
