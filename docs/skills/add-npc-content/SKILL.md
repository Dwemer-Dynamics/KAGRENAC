---
name: add-npc-content
description: Turn sources the user may use into reviewed NPC bios and world facts and import them in one step. Use when the user wants many NPC bios or lore facts, not a single dashboard edit.
---

# Add NPC content

Follow [content authoring](../../CONTENT_AUTHORING.md). This is the order and the rules
people miss. One or two bios are quicker on the dashboard's **Configuration > NPC bios**
page.

## Before you start

- Python 3.9 or later on Windows (`py -3 --version`).
- The real `npc.id` the game adapter sends for each NPC. Never derive it from a page title
  or display name.
- The user's sources and their licence. Only sources the user may use.

## Steps

1. **Workspace outside every checkout and web root**, for example
   `%LOCALAPPDATA%\DwemerDynamics\Kagrenac\projects\<id>\content`. The tool refuses paths
   inside a Git checkout or web folder.
2. **Collect sources.** Offline files are the default. Fetching is optional and takes an
   explicit list of page URLs only: no crawling, and nothing opens a connection without
   `--allow-network` ([Collect sources](../../CONTENT_AUTHORING.md#1-collect-sources)).
3. **Draft candidates.** Drafts are only candidate rows in `review.csv`. The offline draft is
   the default. Model drafting is optional and paid: only with the user's go-ahead, and the
   user types the key at the hidden prompt themselves.
4. **Human review.** The user reads and approves each row. Paraphrase rather than copy
   long passages. Mark each row's availability; only `static` rows export
   ([Review](../../CONTENT_AUTHORING.md#3-review)).
5. **Validate and export** `import.json`, and keep `report.json` with the licences.
6. **Import on the server** with `scripts/import_content.php`: a dry run, then `--check-db`,
   then `--apply --expect-sha256 <sha256 from export>`
   ([Import on the server](../../CONTENT_AUTHORING.md#5-import-on-the-server)).

## Rules

- No spoilers and no progress-dependent facts. There is no quest or chapter gating, so
  every imported row is known from the first turn of every playthrough.
- No live state as lore: location, inventory, relationships and quest state come from the
  game with a source and freshness.
- Never write sourced or generated text into profiles.
- The importer only inserts. Existing rows are kept; change them on the dashboard.
- Keep the workspace private. It is not part of the mod's repository.

## Check

- The dry run and `--check-db` report no problems before `--apply`.
- Ask the user to try one NPC in the game and report the reply
  ([request-game-test](../request-game-test/SKILL.md)).
