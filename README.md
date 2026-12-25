<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/readme/kagrenac-title-dark.png">
    <img src="assets/readme/kagrenac-title-light.png" alt="KAGRENAC" height="96">
  </picture>
</p>

<p align="center"><b>AI Mod Maker. Mod AI into any game.</b></p>

<p align="center">
  <a href="https://dwemerdynamics.com/custom-mods/"><img src="https://img.shields.io/badge/Start%20building-guide-d98f40?style=for-the-badge" alt="Start building"></a>
  <a href="https://www.youtube.com/watch?v=9PtR-eydr7A"><img src="https://img.shields.io/badge/Video-How%20to%20mod%20AI%20into%20any%20game-555?style=for-the-badge&logo=youtube&logoColor=white" alt="Video guide"></a>
  <a href="https://discord.gg/NDn9qud2ug"><img src="https://img.shields.io/badge/Discord-Join-5865F2?style=for-the-badge&logo=discord&logoColor=white" alt="Discord"></a>
  <a href="https://www.patreon.com/DwemerDynamics"><img src="https://img.shields.io/badge/Patreon-Support-F96854?style=for-the-badge&logo=patreon&logoColor=white" alt="Patreon"></a>
</p>

<p align="center">
  <a href="https://github.com/Dwemer-Dynamics/DwemerDistro-Installer/releases/latest"><img src="assets/readme/download-dwemerdistro.png" alt="Download DwemerDistro" width="440"></a>
</p>

## What is KAGRENAC?

KAGRENAC helps you build your own AI mod with the coding agent you already use. Tell it the game, the feature you want and a name for your mod. It plans the gameplay, checks what the game can really do, sets up your mod's server in DwemerDistro and builds a first version for you to try in game. KAGRENAC is the template you build from, not a mod players install.

- **Your coding agent does the work.** It runs setup, writes the plan and tracks progress. You make the choices, add private keys and test in game.
- **It checks the game first.** The agent proves what the game and its mod loader can really do before writing any port code.
- **A mod that is yours.** Each mod gets its own name, server, database and releases.
- **Dialogue first, then more.** Typed chat comes first. Voice, speech input and game actions are added when you ask, and each one is checked in game.

## Get started

You need Windows, Git, a coding agent and the game's own mod tools.

1. **Install [DwemerDistro](https://github.com/Dwemer-Dynamics/DwemerDistro-Installer/releases/latest), then click Update Distro.** It runs your mod's server. Follow the [installation guide](https://dwemerdynamics.com/custom-mods/installation/#InstallDistro).
2. **Clone this repository** on Windows.
3. **Open your coding agent** in the checkout and paste the first prompt below.
4. **Follow [the guided setup](docs/getting-started.md).** The agent runs `project.ps1 new`, which makes your mod its own repository with its own name and guides. Work continues there. You add private keys and test the result in your game.
5. **Keep your mod on GitHub.** Create an empty repository and push your mod to it.

### First prompt for your coding agent

```text
Read AGENTS.md and docs/getting-started.md. Help me build an AI mod.
Reuse what I already told you; ask only for the missing game, starting feature and mod name.
Make the mod with project.ps1 new, then work in that copy and follow its own AGENTS.md.
Plan a meaningful gameplay loop and qualify the game's integration before writing port code.
Prepare the server and providers alongside that research. Use in-game text chat by default;
add voice if requested and speech input only if requested. Run the setup, implement, test,
review the actual changes, and fix findings. Keep keys out of chat and preserve existing work.
```

New words such as *qualify*, *pair* or *Core* are explained in
[Words used here](START_HERE.md#words-used-here).

## Help

- [Installation](https://dwemerdynamics.com/custom-mods/installation/), [configuration](https://dwemerdynamics.com/custom-mods/configuration/) and [testing](https://dwemerdynamics.com/custom-mods/testing/)
- [Sharing a finished mod](https://dwemerdynamics.com/custom-mods/publishing/)
- [Before you start](docs/getting-started.md#before-you-start): the full checklist of tools, with a check for each
- Still stuck? Ask in [Discord](https://discord.gg/NDn9qud2ug).

<details>
<summary><b>For developers and coding agents</b></summary>

Coding agents start with [AGENTS.md](AGENTS.md).

### Requirements

- Windows with Git and a coding agent of your choice. No separate coding model is required.
  The full ordered list, with a check for each, is in
  [Before you start](docs/getting-started.md#before-you-start).
- [DwemerDistro](https://dwemerdynamics.com/custom-mods/installation/#InstallDistro) for the local PHP and
  PostgreSQL server (new mods need PHP 8.4 on Debian 13), with a **compatible Core** (see below). If it is missing, your agent
  can help you install it, but downloads nothing unless you ask; you can keep planning
  meanwhile ([details](docs/getting-started.md#before-you-start)).
- The game's own mod tools or a qualified loader for its exact build. C++ ports and the
  console example need Visual Studio C++ tools; script or managed ports use their own tools.
- An LLM provider for real conversations. Good defaults are OpenRouter
  `google/gemma-4-31b-it` for dialogue and PocketTTS for requested voice.

**Run Update Distro before your first deployment**, including after a fresh base-image
install. It fetches Core's current `main`, including a custom-mod helper that understands
`composer_json` and `web` in the manifest. New mods also need **PHP 8.4 (Debian 13)**:
**Update Distro** does not upgrade Debian 12 (which stays on PHP 8.2), so Debian 12 users
must run the Debian 13 upgrade in the Launcher's OS maintenance first. The version label
alone is not a compatibility test: check the helper and PHP version after updating. Deploy
refuses an incompatible Core or PHP version before installing source; do not bypass that
guard. The required helper switches, checks and manual route are in
[setup compatibility](docs/getting-started.md#before-you-start).

### What is included, and what each game needs

Every new mod starts from [`starter/`](starter/README.md), which is laid out like CHIM 4, and gets
its own repository, name, server, database and private pairing. The
game-side work (native input and UI, reading game state, playing voice, running actions,
loading through the game's mod loader) is built and verified for the game you choose.

| Component | Included | Evidence boundary |
|---|---|---|
| Server | Replies that arrive line by line, game events, history and memory that follow the loaded save, settings, profiles, connectors, plugins and a dashboard | The test connectors are repeatable; real providers need their own test |
| C++ client | Asynchronous dialogue over HTTP and WebSocket, cancellation, action handlers, answers to the server's questions | Builds for x64 and x86; the console simulates a game |
| Voice | PocketTTS and other speech services; optional transcription | Off by default. Each game port must implement playback and requested microphone input |
| Engine ports | A process for planning and qualifying a game integration, plus a data-only build-record contract | No game port ships with this template; each mod builds and verifies its own |
| Install and pairing | Committed-source deploy, named server roots and private client config | Requires compatible Core; installing the server alone does not install a game plugin |

The model can request allowlisted actions. Both server and client validate them; the game
must provide a real handler and observe its outcome. A returned action is not proof it ran.

### How a mod is built

**Brief → gameplay design → game integration proof → first connected prototype → expansion.**

The first prototype should show the requested loop in game, with current game context,
a visible recipient, free typed chat, a reply and any requested voice or qualified action.
Automatic remarks must respond to meaningful observed events, yield to player input and
end cleanly. A probe, mocked conversation or external chat window is not that prototype.

After one-time installation and pairing, the mod loads and connects through the game's
normal mod loader. The player starts DwemerDistro and the game; no per-session transport
or provider-arming command. See [installed startup acceptance](docs/ENGINE_PLANNING.md#installed-startup-acceptance).

### Directory map

| Path | Purpose |
|---|---|
| `starter/` | **What a new mod is made of**: server, client, tools and guides in CHIM 4's layout. `project.ps1 new` copies it and puts in the mod's own name. |
| `scripts/` | `project.ps1 new` and `publish.py`; the rest is for the older base |
| `docs/` | [Guided setup](docs/getting-started.md), [decisions](docs/MIGRATION_PLAN.md) and research; the rest is for the older base |
| `AGENTS.md` | Rules for coding agents |

Everything else is the **older base** (protocol 1, plain PHP). It stays so that mods made from it can still take fixes.
New mods do not contain it.

| Path | Purpose |
|---|---|
| `*.php` (root) | Server endpoints, one small file each (`turn.php`, `event.php`, `decision.php`, ...) |
| `lib/`, `sql/` | Server services and helpers; numbered database migrations |
| `config/` | `config.example.php`; your private `config/config.php` is untracked |
| `ui/` | Dashboard pages, styles and branding images |
| `client/` | Shared C++ client library and console example; [client guide](client/README.md), [client rules](client/AGENTS.md) |
| `ports/` | Where such a mod keeps its game-specific source; see [ports/README.md](ports/README.md) |
| `PROJECT.md` | Such a mod's brief, plan, status and evidence record |
| Other root `*.md` | References listed below (setup, providers, protocol, dashboard, security) |
| `dwemer-mod.json` | The older base's own identity |

### References

| Need | Read |
|---|---|
| Start a mod | [Guided setup](docs/getting-started.md) |
| Look up anything about a new mod | [Its documentation](starter/docs/README.md): protocol, server, client, recipes, publishing |
| See why new mods look the way they do | [Decisions](docs/MIGRATION_PLAN.md) |
| Find modding tools for a game | [Research leads](docs/research/MODDING_TOOLS.md) |

For the older base:

| Need | Read |
|---|---|
| Design the experience | [Gameplay design](docs/GAMEPLAY_DESIGN.md), [engine planning](docs/ENGINE_PLANNING.md) |
| Find a reference or diagnose a request | [START_HERE.md](START_HERE.md) |
| Install, pair, update or remove | [SETUP.md](SETUP.md), [legacy launcher branch route](LAUNCHER_CUSTOM_MOD.md) |
| Configure models and voice | [CONNECTORS.md](CONNECTORS.md) |
| Use or extend the dashboard | [UI_GUIDE.md](UI_GUIDE.md) |
| Implement the protocol | [PROTOCOL.md](PROTOCOL.md), [client guide](client/README.md), [architecture](docs/ARCHITECTURE.md) |
| Extend a port | [Agent playbook](docs/agent-playbook.md), [port recipes](docs/feature-recipes/PORT_RECIPES.md), [engine evidence record](docs/engine-packs/ENGINE_PACK.md) |
| Add NPC bios and world knowledge in bulk | [Content authoring](docs/CONTENT_AUTHORING.md) |
| Rebrand your mod | [MAKE_IT_YOURS.md](MAKE_IT_YOURS.md) |
| Share a finished mod | [Community publishing](docs/PUBLISHING.md) |

</details>

## License

See [LICENSE](LICENSE).

<p align="center"><a href="https://dwemerdynamics.com"><sub>A Dwemer Dynamics project</sub></a></p>
