---
name: deploy-and-pair
description: Deploy the mod's server into DwemerDistro, configure providers and pair the game client. Use for any install, update, deploy, configure or pairing request.
---

# Deploy and pair

Use `scripts\project.ps1` for everything. Commands and options are in
[getting-started, project.ps1](../../getting-started.md#scriptsprojectps1).

## Rules

- Use the DwemerDistro the user names. Never reinstall or replace it as part of setup. If
  none is installed, see [Before you start](../../getting-started.md#before-you-start).
- Never hand-edit the distro: no changes to Apache sites, ports, users, permissions or Core
  scripts. Core and `project.ps1` own them. If something there is wrong, report it.
- Deploy installs committed HEAD only. Commit first; deploy refuses dirty or untracked files.
- Never adopt, repoint or overwrite another mod's install, database or pairing.
- Keys go on the dashboard **API keys** page or in private config, never in chat, commits
  or logs.
- Keep both action lists empty (`-AllowedActions none`) until conversation works.

## Order

1. `new`: from a template checkout only. It creates the mod's own copy with its own id;
   deploy refuses the template's `example-server` for a new install. Review and commit the
   copy, then work there. See [New project](../../getting-started.md#new-project).
2. `doctor`: read-only. WARN and SKIP lines still need action; exit 0 does not mean ready.
3. `check`: PHP, shell and client build checks.
4. Commit, then `deploy`: installs HEAD, protects the route, checks health and HTTP 403 on
   private paths.
5. `configure`: provider, voice and server actions. Start with `-LlmProvider mock`.
6. `pair`: writes a new private client config. It never overwrites a different pairing.

## Check

- `health.php` returns 200 and `schema` equals `expected_schema`.
- `doctor` reports all exposure probes denied (HTTP 403).
- A real provider is ready only after the dashboard **Send test**, or
  `configure -TestProviders`, returns a real reply.
- Voice works only when a person heard it. See the
  [evidence-report](../evidence-report/SKILL.md) skill.
- Problems: [SETUP.md, Troubleshooting](../../../SETUP.md#troubleshooting).
