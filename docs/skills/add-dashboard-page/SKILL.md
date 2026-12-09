---
name: add-dashboard-page
description: Add or change a page in the mod's web dashboard (ui/). Use for any dashboard, settings or admin page work.
---

# Add a dashboard page

Follow [UI_GUIDE.md, Add a page](../../../UI_GUIDE.md#add-a-page) and its
[Prompt for a coding agent](../../../UI_GUIDE.md#prompt-for-a-coding-agent). This adds the
checks people most often miss.

## Rules

- Start from `ui/examples/blank.php` and the shared header and footer. Register the page once
  in `ui/navigation.php`.
- Reuse `.chim-panel`, `.fields`, `.links` and `.table-wrap`. Do not write a new layout or
  new colours for one page.
- Escape every printed value with `e()`. Call `check_csrf()` (`ui/common.php`) on every POST
  that changes something.
- Save settings only through `config_update()` in `lib/config_writer.php`. Add a new key to
  `CONFIG_EDITABLE_KEYS` on purpose. Show secrets as "Saved" or "Not set", never their value.
- Keep queries parameterised and bounded. Opening a page must not start slow work such as a
  backup, a provider call or a full table scan.
- No polling loops, frameworks or schema changes unless the user asked for them.

## Check

- `php -l` on every changed PHP file.
- Open the page on the deployed server. Check a desktop width and a narrow width, keyboard
  navigation, and its error states (missing config, database down, invalid input).
- Report which of these you checked in a browser and which you did not.
