# Plugins

A plugin is a folder here with two files. Drop it in, open **Plugins** on the dashboard and turn it on.

| File | Holds |
| --- | --- |
| `plugin.json` | Id (the folder name), name, version, `"api": 1`, hooks, permissions, settings |
| `plugin.php` | Returns one object that extends `Mod\Managers\Plugin\Plugin` |

Start from [`speech-style`](speech-style/plugin.php).

## Hooks

| Name In `plugin.json` | Method | When It Runs |
| --- | --- | --- |
| `prompt_section` | `promptSection()` | Before every reply. Returns text for the model. |
| `reply_text` | `replyText()` | For every line, before it is shown and spoken. Returns the line. |
| `dialogue_heard` | `dialogueHeard()` | In the background, after the player heard a line. |

The first two run while the player waits. Keep them fast and never call another service from them. Do slow work in
`dialogueHeard()` and save the result with `$context->write()`.

`PluginContext` is all a plugin needs: `npcName`, `playerName`, `setting()`, `read()`, `write()` and, with the
permission `read_game`, `askGame()`.

## Safety

- A plugin is off until the player turns it on.
- A failing plugin never stops a reply. Five failures in a row turn it off, with the reason on its card.
- **A plugin runs with the same rights as the server.** Permissions show what it says it uses; they do not lock it in.
  Install only plugins you trust.
- Plugins you add yourself are ignored by Git, so an update keeps them. A plugin that belongs to the mod needs its own
  line `!/plugins/<id>/` in `server/.gitignore`.
