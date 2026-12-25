# Getting started: make your own mod

Talk to your coding agent. It checks the tools, makes your mod its own repository and continues
there. You make the choices, enter keys privately and test in game.

1. [Before you start](#before-you-start): the tools.
2. [New project](#new-project): make the mod.
3. **Work in the new mod**, with its own `docs/getting-started.md`: server, client, language
   model, voice and game plugin.

Does your mod speak protocol 1, with `scripts\project.ps1` in it? Then use
[Older mods](#older-mods).

## Before you start

You need Windows, a coding agent and the selected game's mod tools. Set up the rest in this
order; run each check in PowerShell:

1. **Git**, with your name and email set for commits. Check: `git --version`,
   `git config --global user.name` and `git config --global user.email` each print a value.
2. **A GitHub account** to keep your mod online. The GitHub CLI (`gh`) is needed only to
   [publish a release](PUBLISHING.md#publish-after-approval). Check: `gh auth status`.
3. **Visual Studio 2022 with "Desktop development with C++"** (MSVC and CMake), only for the
   C++ console and native C++ ports; do not require it for every script port. Check:
   `& "${env:ProgramFiles(x86)}\Microsoft Visual Studio\Installer\vswhere.exe" -products * -requires Microsoft.VisualStudio.Component.VC.Tools.x86.x64 -property displayName`
   prints a name.
4. **WSL and DwemerDistro**, on Debian 13 (PHP 8.4) and updated with **Update Distro** (see Core compatibility below).
   Check: `wsl -l -q` lists the distro.
5. **Python**, only for author tools: 3.9 or later for
   [content authoring](CONTENT_AUTHORING.md), 3.11 or later to
   [package and publish](PUBLISHING.md#build-and-review). Players never need it.
   Check: `py -3 --version`.

Use the one DwemerDistro the user names. If several are installed, ask which one. Never
reinstall or replace an existing distro as a setup step.

**No DwemerDistro yet?** The agent offers brief help and the
[installation guide](https://dwemerdynamics.com/custom-mods/installation.html#InstallDistro)
once. It downloads or runs an installer only when you ask. You can defer installation:
gameplay planning, engine research and independent source/build work continue, with
server setup recorded as pending in PROJECT.md. Deployment, pairing, provider tests and
connected gameplay still need a compatible, running distro.

**Core compatibility:** run **Update Distro**, including after a fresh base-image install.
The launcher fetches Core's current `main` and installs its helpers; no launcher rebuild is
needed for this compatibility update. A new mod needs a Core that understands `composer_json`,
`web` and `requirements.php` in the manifest, **and** PHP 8.4 (Debian 13). **Update Distro**
keeps Debian 12 on PHP 8.2; if your distro is on Debian 12, run the Debian 13 upgrade in the
Launcher's OS maintenance first. `doctor` and `deploy` refuse an older Core or PHP version and
say so. If that still happens after an update, inspect the failed updater step. Do not weaken
the check or patch shared tools silently.

`doctor` is diagnostic, not a readiness test. It does not start a stopped distro. Read each
WARN against what you chose:

- A WARN about something your mod needs (Core, the server, the provider or voice you picked)
  needs action before you rely on that part.
- A WARN about an optional service you did not choose, such as local port 1234 when using
  OpenRouter, can be ignored.

## New project

Create the parent folder first. Run this from the KAGRENAC clone:

```powershell
New-Item -ItemType Directory -Force D:\Mods | Out-Null
powershell -ExecutionPolicy Bypass -File scripts\project.ps1 new `
  -Destination D:\Mods\MyMod -Id my-mod -Name "My Mod" `
  -Game "<game>, <installed version>" -Feature "Talk to nearby NPCs in game" `
  -Engine <engine-folder> -InteractionMode manual -Voice none -WslDistro <distro>
```

Only `-Destination`, `-Id` and `-Name` are required.

| Option | Holds |
|---|---|
| `-Destination` | A new folder on a local disk, outside every checkout and web root |
| `-Id` | 3-32 characters: `a-z`, `0-9`, single hyphens. It never changes after installation. |
| `-Name` | The name players see |
| `-Game` | The game's name; after a comma, its version and mod tools |
| `-Feature`, `-InteractionMode`, `-LlmProvider`, `-Voice` | Noted in the new `PROJECT.md` |
| `-Engine` | The folder for the game plugin, `client/ports/<engine>/` |
| `-ServerFolder` | The server's folder and address. Default: `<Name>Server` |
| `-Description`, `-Author`, `-Icon`, `-Banner` | The mod's [card](#card) |

The result is a complete mod in CHIM 4's layout, with its own name everywhere:

| Folder | Holds |
|---|---|
| `server/` | PHP 8.4 server and dashboard |
| `client/` | C++ library, console test program and `ports/` for the game plugin |
| `docs/` | Its own guides |
| `tools/` | `mod.ps1` for checks, building, deploying and pairing; `publish.py` for releases |

`new` copies committed files only and runs `git init`. It commits nothing. Review the copy, commit
it, and continue there:

```powershell
Set-Location D:\Mods\MyMod
git add -A
git commit -m "Start My Mod from KAGRENAC"
powershell -ExecutionPolicy Bypass -File tools\mod.ps1 doctor -WslDistro <distro>
```

Next: `docs\getting-started.md` in the new mod.

The copy has no remote. To keep it on GitHub, create an empty repository (no README,
licence or `.gitignore`), then `git remote add origin <url>` and `git push -u origin main`.
GitHub's **Use this template** is not needed: it copies KAGRENAC itself.

### Card

The launcher and the Dwemer Dashboard show each installed mod as a card. Settle it from the
conversation, not with a form. Artwork is never required.

- **Description:** one line, at most 300 characters, on what the player does.
- **Author:** only a name or team the user gives.
- **Artwork:** only files the user may use. Banner 1280 x 720, icon 512 x 512, PNG or JPEG, at
  most 4 MiB each. Never stretch them. Note the source and licence in the mod's `PROJECT.md`.

## Older mods

The rest of this page is for mods made before `starter/` existed: protocol 1, with
`scripts\project.ps1` in the mod. Nothing changes for them, and nothing has to be moved.

### Repository layout

**One source repository per mod**: server at the root or in `server/`, game client under
`client/` or `ports/<engine>/`. Runtime copies are not separate repos.

### Where each copy lives

| Copy | Job |
|---|---|
| Windows development checkout | Agent, source edits and build commands |
| WSL server install | PHP runtime, database, private server config and dashboard |
| Game runtime/mod folder | Installed plugin and private paired client config |

Keep builds and paired configs outside source and every web root. A user-chosen D: build
root is fine; record it in PROJECT.md. The deployed server is a committed runtime copy,
not a second development checkout.

### `scripts\project.ps1`

Run these developer commands with Windows **powershell.exe**, from the mod's own checkout.
They are setup/check tools, not the player's per-session launch steps.

| Command | Purpose |
|---|---|
| `new` | Only in the KAGRENAC clone: make a [new project](#new-project) |
| `doctor` | Read-only tool, distro, server and exposure diagnostics; WARN/SKIP are not readiness |
| `setup` | Build the console/shared C++ client; optional for a port that does not use it |
| `check` | PHP/shell checks and warning-free x64/x86 client build; no database writes |
| `deploy` | Install/update committed HEAD through Core, preserving private config and data |
| `configure` | Change the owned install's provider, voice or server action allowlist |
| `pair` | Write a new private client config, without printing a token |
| `package` | Package committed server source and an external client build as release ZIPs for review; see [community publishing](PUBLISHING.md#build-and-review) |
| `publish` | After approval, publish a reviewed release to the exact authorized repository; see [community publishing](PUBLISHING.md#publish-after-approval) |

### Card identity and local preview

The launcher and the Dwemer Dashboard show each installed mod as a card over the optional
`assets` icon and banner. The Dashboard card's text is only the `name` title and the installed
server version (`SERVER_VERSION` in `lib/version.php`). `description`, the optional `author`
credit and, for a version 2 manifest, `game.name` remain manifest metadata that the launcher
shows. This is a light step taken from the conversation, not a form; artwork is never required.

- **Description:** one line (at most 300 characters) on what the player does, written from the
  brief. Claim nothing the evidence does not show.
- **Author:** only a name or team the user gives. Never guess one.
- **Artwork:** only files the user supplies or picks and may use, with where each came from
  in PROJECT.md and the source and attribution beside the images (for example
  `ui/images/ART_SOURCES.md`). Commit them under `ui/images/` and name them in `assets`.
  - **Recommended banner:** 1280 x 720 (16:9), PNG or JPEG, at most 4 MiB.
  - **Recommended icon:** 512 x 512 PNG, transparent background preferred.
  - **Preparing art:** preserve proportions and never stretch. Crop to fit only when nothing
    important is lost; if a crop would cut the title or logo, scale the whole picture to fit
    and pad the rest with a colour matching its edges. Keep text clear of the edges. Record the
    original file's dimensions and hash separately from the resized copy.
  - **Accepted:** any PNG or JPEG whose content matches the name, at most 4 MiB and
    16-4096 pixels per side. The Dashboard shows the banner whole in a 16:9 area. Without a
    banner it shows the icon as an emblem, and without either a monogram of the name.

  Third-party art kept for a local install only must be removed before the project is shared.

`project.ps1 check` and `doctor` review the card: an `assets` path Core would refuse is a
FAIL; a generic description, the inherited KAGRENAC image, or a file outside the Dashboard's
limits is a WARN.

Preview it through the normal route, not a separate tool. Commit the change, then
`project.ps1 deploy -WslDistro <distro>` installs or updates that commit, and Core records
the manifest identity, metadata and artwork from it. Open the Dwemer Dashboard home page
and the launcher's Mods page to check the card at desktop and narrow widths. The same commit
deploys only once, so a branding fix needs a new commit. A card being shown means the install
finished; it is not a health check.

### Deploy and pair

Deploy refuses dirty/untracked files and the template's `example-server` for a new install.
It exports HEAD, protects the route before installation, installs that exact commit and
checks health plus HTTP 403 on protected paths. A repeated deploy at the same commit does
not update code or rewrite private config. A new commit is backed up and fast-forwarded.
The deployment record lives outside source under `%LOCALAPPDATA%\DwemerDynamics\Kagrenac`.

Core can leave config readable but not dashboard-writable. Deploy checks saving as
`www-data` and repairs ownership through that commit's installer when needed, verifying
config bytes and the lock are preserved. Launcher/Core updates may restore read-only
ownership; run deploy again if doctor reports that condition.

Once the port's runtime exists, pair into its private config path:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\project.ps1 pair -WslDistro <distro> `
  -OutFile D:\build\my-mod\runtime\config.json -AllowedActions none
```

Pair defaults to this project's own registered server. Use `-ServerUrl` for a different
listener; `-WslServerPath` explicitly names an existing manual install. Same URL/token/session
keeps an existing config byte for byte; different pairing is refused, never overwritten.
Identity/voice options shape a new file only. Use the port's instructions for native fields.

### Configure providers, voice and actions

Keep conversation qualification actionless on **both** sides:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\project.ps1 configure -WslDistro <distro> `
  -LlmProvider mock -Tts off -AllowedActions none
```

For real dialogue, use the user's configured provider. The recommended default is
OpenRouter `google/gemma-4-31b-it`; supported bounded decisions use `typesafe/jev-1.13`.
JEV's shipped endpoint selects an answering NPC, not arbitrary actions. See
[CONNECTORS.md](../CONNECTORS.md) for configuration and contracts.

Set the key privately on the dashboard's **API keys** page, under **Configuration**. For a mod
with its own server folder it is at `http://127.0.0.1:19000/<Name>Server/ui/api_keys.php`, for example
`http://127.0.0.1:19000/MyModServer/ui/api_keys.php` (see [Server folder](#server-folder)).
After setting the key with OpenRouter selected, an agent can use:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\project.ps1 configure -WslDistro <distro> `
  -LlmProvider openrouter -LlmModel google/gemma-4-31b-it -AllowedActions none
```

`-ReuseProviderFrom <private-config-path>` copies only the OpenRouter LLM key from a source
the user explicitly named; never silently reuse another product's private config.
For requested voice, verify PocketTTS is installed/running, then use
`-Tts pockettts -TtsVoice alba`. Other settings and providers stay on the dashboard.
`configure` uses the existing config writer as `www-data`, preserving secrets, database,
unknown settings, permissions and lock. Repeating identical settings writes nothing.

Test only with authority. The dashboard **LLM > Send test** supports a dialogue-only check.
`configure -TestProviders` instead makes **one real turn and one speech call**, without
retry. It requires real dialogue and enabled voice, no automatic memory/vector search, and
no default-profile model/mode override. It prints status/counts and WAV metadata, never
keys, reply text or audio. A generated WAV is not heard voice. Do not invoke it for mock-only
or text-only validation.

Nonempty action configuration needs `-Build <port-build-folder>` with validated
[build records](PORT_BUILD_RECORDS.md), or `-ConsoleClient` for the simulated follow exercise.
Pair checks the client's capabilities separately. Omitting `-AllowedActions` preserves
legacy defaults, so pass `none` explicitly until the actual handlers are qualified. A
supported build is a candidate; each action still needs its own in-game outcome check.

### Server folder

The manifest's `server_folder`, for example `MyModServer`, is the folder under
`/var/www/html/`, served at `http://127.0.0.1:19000/MyModServer`. Core still manages its
database (`custom_<id>`, hyphens become underscores), backups and lifecycle.

Resolve an existing install from Core's registry, then the manifest, then the legacy
`custom-mods/<id>` fallback. Old copies stay compatible. Moving an existing install is a
separate explicit `ddistro_custom_mod migrate-root` operation, not an automatic update.
The template retains its `example-server` manifest identity.

For sharing a completed mod, use [community publishing](PUBLISHING.md): package selected
client/server files from one repository, then publish after reviewing the exact release.
For manual installation, maintenance, recovery and removal use [SETUP.md](../SETUP.md).
For engine-specific build/install acceptance use the port's maintained route and
[installed startup acceptance](ENGINE_PLANNING.md#installed-startup-acceptance).
