# Getting Started

From a fresh copy to the first conversation in the game. The numbers match the stages in [PROJECT.md](../PROJECT.md).
Write down the state there as you go.

## Before You Start

| You Need | For | Check |
| --- | --- | --- |
| Windows and Git | Everything | `git --version` |
| [DwemerDistro](https://github.com/Dwemer-Dynamics/DwemerDistro-Installer/releases/latest) on Debian 13 (PHP 8.4), after **Update Distro** | Running the server | `tools\mod.ps1 doctor` |
| Visual Studio 2022 with **Desktop development with C++** | The client | `tools\mod.ps1 doctor` |
| The game and its mod tools | The plugin | [Game Integration](game-integration.md) |

Run commands in Windows PowerShell in the root of this repository. If scripts are blocked, put
`powershell -ExecutionPolicy Bypass -File` in front.

```powershell
tools\mod.ps1 doctor -WslDistro <distro>
```

`wsl -l -v` lists the distro names.

## 1. Brief

Fill in **Brief** and **Gameplay Design** in PROJECT.md. Reuse what the user already said and ask only for what is missing.
A mod where the player talks to one NPC needs a few words per row. [Gameplay Design](gameplay-design.md) helps with more.

## 2. Integration Plan

Find out how the game loads mods, takes input, shows text and identifies NPCs. [Game Integration](game-integration.md)
shows how. The next stages do not wait for this.

## 3. Server In DwemerDistro

Commit first. Only committed files are installed.

```powershell
git add <files>
git commit -m "Set up the mod"
tools\mod.ps1 deploy -WslDistro <distro>
```

The command hands the commit to DwemerDistro, which installs the packages, makes the database, writes the private config
and starts the services. It prints the dashboard's address. Run the same command to update; your settings and your data
stay.

Open the dashboard. **Test Chat** already works, with test replies.

## 4. Connect The Client

Build it, then write the private config next to the program:

```powershell
tools\mod.ps1 build
tools\mod.ps1 pair -WslDistro <distro> -OutFile <folder of ExampleModClient.exe>\config.json
```

Then in that folder:

```powershell
.\ExampleModClient.exe --health
.\ExampleModClient.exe --say "Hello"
```

`config.json` holds the server's secret. Keep it out of the repository, chats and screenshots.

**Game on another computer?** Copy `config.json` there and change `server_url` to the address of the server's computer.
That computer must accept connections: DwemerDistro's setting `CUSTOM_MODS_BIND` decides who can reach custom mods. Do this
only in a network you trust.

## 5. Language Model And Voice

The user does this on the dashboard, because it needs their keys. The Home page's Quickstart leads through it.

1. **Settings** > **Connectors**: open `OpenRouter`, enter the key and press **Save Connector**. Then press **Test** and
   **Use For Everyone**.
   `google/gemma-4-31b-it` is a good start. `DwemerLLM (Local)` needs no key.
2. For a voice, do the same with `PocketTTS (Local)` and turn on **Spoken Voice** under **Global Settings**. Install PocketTTS in
   DwemerDistro first.
3. For speech input, use `Parakeet (Local)`.
4. Try it in **Test Chat**. This calls the real service, which may cost money.

## 6. The Game Plugin

1. **6a.** Write the plugin in `client/ports/<engine>/` with the [Game Adapter](game-adapter.md) guide until it builds.
2. **6b.** Install it with its `config.json`. The dashboard's **Status** page shows when the game is connected.
3. **6c.** The user starts the game the normal way, talks to an NPC and reports what they saw and heard.
4. **6d.** Add actions one at a time. Each one counts when the user saw it happen.

## 7. More

Pick the next thing from the [recipes](recipes.md). When the mod is ready for others, read [Publishing](publishing.md).

## When Something Fails

| You See | Do |
| --- | --- |
| Deploy: Core is too old | Click **Update Distro**, then try again |
| Doctor or deploy: needs PHP 8.4 (Debian 13) | **Update Distro** keeps Debian 12 on PHP 8.2. Run the Debian 13 upgrade in the Launcher's OS maintenance, then try again |
| Deploy: files are not committed | Commit them, or put them away |
| `401 unauthorized` | Pair again into a new file; the token in `config.json` is not the server's |
| `503 not_migrated` | Deploy again. In DwemerDistro's log, look for the failed migration |
| Lines arrive about a second late | The doorbell is not connected. See **Status** on the dashboard |
| Only test replies | No language model was chosen under **Connectors** |
