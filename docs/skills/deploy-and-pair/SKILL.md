---
name: deploy-and-pair
description: Deploy a mod's server into DwemerDistro, configure providers and pair the game client. Use for any install, update, deploy, configure or pairing request.
---

# Deploy and pair

**If the mod has `scripts\project.ps1`** (a copy of this template), use it for everything.
Commands and options are in [getting-started, project.ps1](../../getting-started.md#scriptsprojectps1).

**Otherwise**, use the mod's own documented deploy route. A custom mod installs through
Core's custom-mod manager: a Git install from its `dwemer-mod.json` manifest, or a release
install with `release-install --expect-commit`. Core's `CUSTOM_MODS.md` describes both.

## Rules

- Use the DwemerDistro the user names. Never reinstall or replace it as part of setup. If
  none is installed, see [Before you start](../../getting-started.md#before-you-start).
- Never hand-edit the distro: no changes to Apache sites, ports, users, permissions or Core
  scripts. Core and the mod's deploy tool own them. If something there is wrong, report it.
- Deploy committed source only. Commit first.
- Never adopt, repoint or overwrite another mod's install, database or pairing.
- Keys go in the dashboard's keys page or in private config, never in chat, commits or logs.
- Keep action lists empty until conversation works.
- Install through Core's custom-mod manager, not a hand-made Apache site. A mod installed
  another way misses Core's shared API keys and its launcher card.
- Every branch the manifest offers must exist on the remote.
- Server code must not hard-code its own URL path; it may live at `/<Name>Server/` or
  `/custom-mods/<id>/`.
- If a security or permission check refuses (for example the PHP preflight, or a web root
  that other users can change), stop and report it. Never bypass, disable or work around the
  check, and never stop another product's service to get past it.

## Order with project.ps1

1. `new`: from a template checkout only. It creates the mod's own copy with its own id;
   deploy refuses the template's `example-server` for a new install. Review and commit the
   copy, then work there. See [New project](../../getting-started.md#new-project).
2. `doctor`: read-only. A WARN or SKIP about something the mod needs still needs action; one
   about an optional service the user did not choose can be ignored. Exit 0 does not mean
   ready.
3. `check`: PHP, shell and client build checks.
4. Commit, then `deploy`: installs HEAD, protects the route, checks health and HTTP 403 on
   private paths. A refused deploy may already have saved the route protection and a private
   source cache; it creates no server folder, database or deployment record. Fix the cause
   and run `deploy` again.
5. `configure`: provider, voice and server actions. Start with `-LlmProvider mock` and
   `-AllowedActions none`.
6. `pair`: writes a new private client config. It never overwrites a different pairing.

## Check

- The health URL returns 200. Core requires only that. This template also reports `schema`
  equal to `expected_schema`.
- Private paths (`.git`, config, source folders) return 403 on every listener.
- A real provider is ready only after a real test reply (the dashboard's send test, or
  `configure -TestProviders` in this template).
- Voice works only when a person heard it. See the
  [evidence-report](../evidence-report/SKILL.md) skill.
- Problems: [SETUP.md, Troubleshooting](../../../SETUP.md#troubleshooting) and the
  [debug-a-turn](../debug-a-turn/SKILL.md) skill.
