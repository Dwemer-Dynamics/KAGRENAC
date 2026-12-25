<h1 align="center">Example Mod</h1>

<p align="center"><b>AI Framework for Example Game.</b></p>

## What Is Example Mod?

Talk to the characters of Example Game in your own words. They answer, remember, and react to what happens around them.

- **Real conversations.** Type what you want to say. Every character answers as themselves.
- **They know where they are.** Replies fit the place, the moment and what just happened.
- **They remember.** Loading an older save takes their memory back too.
- **Your choice of AI.** Pick the language model and the voice on a dashboard in your browser.

## Get Started

> This mod is in development. [PROJECT.md](PROJECT.md) shows what works in the game today.

1. **Install [DwemerDistro](https://github.com/Dwemer-Dynamics/DwemerDistro-Installer/releases/latest)** (Debian 13 /
   PHP 8.4) and click **Update Distro**. If your distro is still on Debian 12, run the Debian 13 upgrade in the
   Launcher's OS maintenance first. It runs the mod's server on your PC.
2. **Install the server.** In DwemerDistro, open **Mods** > **Custom Mods** and add this mod.
3. **Install the game plugin** as described on the release page.
4. **Open the dashboard** from DwemerDistro and follow the Quickstart. A new installation answers with test replies until
   you choose a language model.
5. **Start the game** and talk to someone.

## Help

- **No answer?** Open **Control Panel** > **Status** on the dashboard. It names the part that does not run.
- **Strange answers?** **Control Panel** > **Activity** shows each reply and each error.
- [Installation guide](https://dwemerdynamics.com/custom-mods/installation/)

<details>
<summary><b>For Developers</b></summary>

| Folder | Holds |
| --- | --- |
| [`client/`](client/README.md) | The game's side: C++ library, console test program, game plugin in `ports/` |
| [`server/`](server/README.md) | PHP 8.4 and PostgreSQL server with the dashboard |

Client and server change together, in one pull request. Start with [Getting Started](docs/getting-started.md) and the
[documentation](docs/README.md). Coding agents start with [AGENTS.md](AGENTS.md) and [PROJECT.md](PROJECT.md).

</details>

## License

[GPL-3.0](LICENSE). See also the [third-party notices](THIRD_PARTY_NOTICES.md).

<p align="center"><sub>Made with <a href="https://github.com/Dwemer-Dynamics/KAGRENAC">KAGRENAC</a></sub></p>
