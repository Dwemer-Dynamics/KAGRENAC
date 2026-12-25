# Publishing

Only publish when the user says so. A published release is public at once.

## Before The First Release

1. Put the mod on GitHub, in a public repository.
2. Complete `server/dwemer-mod.json` in a commit of its own, on a branch named `release`. **Only this branch has
   version 2.** `deploy` needs version 1, so your work goes on in the main branch:

   | Field | Holds |
   | --- | --- |
   | `schema_version` | `2` |
   | `name`, `description`, `author` | The card in DwemerDistro |
   | `project_url` | `https://github.com/<owner>/<repository>` |
   | `assets` | `icon` (PNG, 512 × 512) and `banner` (1280 × 720, up to 4 MB) |
   | `game` | The game, below |
   | `distribution` | What goes into the two packages, below |

   ```json
   "game": {
     "id": "your-game",
     "name": "Your Game",
     "executable": "YourGame.exe",
     "enable_in_game": "Turn on Example Mod under Mods, then load a save."
   },
   "distribution": {
     "server": { "root": "server", "include": ["**"], "exclude": ["**/.gitignore"] },
     "client": {
       "root": ".",
       "include": ["ExampleMod.dll", "config.example.json"],
       "exclude": [],
       "install": { "profile": "game-directory", "path": "Mods/ExampleMod", "config_path": "config.json" }
     }
   }
   ```

   The client's `root` is a folder inside the built plugin's folder. `path` is the plugin's place in the game's folder,
   and `config_path` is where the player's private config goes inside `path`. `game` may also hold `steam_app_id`,
   `version`, `loader` and `loader_path`.
3. Use only artwork you may share: no pictures from stores, launchers or the game's files. Write down the source and the
   license in [PROJECT.md](../PROJECT.md).

## Release

Needs Python 3.11 or newer and the `gh` program, signed in.

1. In the main branch, set the version in `server/VERSION`, such as `1.0.0`, and commit. Then switch to `release`, merge
   the main branch into it, and push both.
2. Make the packages. Both folders are outside the repository; the second one is new.

   ```powershell
   python tools\publish.py package --client-dir <folder of the built plugin> --version v1.0.0 --output <new folder>
   ```

3. Open both ZIP files. They must hold everything the mod needs, and no `config.json`, keys, logs or game files.
4. Install them on a clean DwemerDistro and a clean game, and play the loop once. For the server, copy the new folder into
   the distro and run this as root, taking `release.commit` and `release_hash` from the first command:

   ```bash
   ddistro_custom_mod release-check --local-release /full/path/kagrenac-release.json --json
   ddistro_custom_mod release-install --local-release /full/path/kagrenac-release.json \
     --expect-commit <commit> --expect-release <release_hash>
   ```

5. After the user's yes:

   ```powershell
   python tools\publish.py publish --output <that folder> --confirm-publish <owner>/<repository>
   ```

The release then has `example-mod-server.zip`, `example-mod-client.zip` and `kagrenac-release.json`. The command also gives
the repository the topic `kagrenac-mod`, by which DwemerDistro finds mods.

Never change a published version. Publish a new one.

## What Players Do

In DwemerDistro: **Mods** > **Custom Mods** > **Browse Mods**, then **Install server**. **Download mod release** gives them
the client package, which they install through the game's loader. DwemerDistro does not put files into the game. Say so on
the release page.

## Changes In A Release

Write what players notice, one line each. Say when they must update both parts.
