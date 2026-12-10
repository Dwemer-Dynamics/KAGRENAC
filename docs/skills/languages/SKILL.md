---
name: languages
description: File size guidance and language rules for PHP, C, C++, C#, Python, game scripts and other mod languages. Use before writing or reviewing code in any of them.
---

# Languages and file sizes

A mod's server is usually PHP, sometimes C# or Python. The game side uses whatever its
engine or loader needs: C++, C, C#, Lua, the game's own script language, or others. These
rules add to the [code-style](../code-style/SKILL.md) skill.

## Use the repository's setup

- Use the language version, compiler standard and warning level the repository's build
  files already set. Check them before editing. This template's client uses C++17 and `/W4`;
  game SDK plugins often need C++20 or C++23.
- Add no new warnings at that level. Fix the cause; do not silence it.
- Follow the existing style of the file you are editing. Do not reformat code you did not
  change.
- Add no new dependency, package or framework unless the user asks.
- Match the game's architecture: a 32-bit game needs a 32-bit (x86) build, a 64-bit game an
  x64 build. Check the installed game, not a guess.

## File and function size

- For new files, aim for under about 400 lines (PHP, scripts) or 800 lines (C, C++, C#).
  Past that, split by feature, such as one file per endpoint or per game system. Do not
  split into many tiny files.
- Aim for a function to fit on one screen, about 60 lines. Longer is fine when it reads top
  to bottom without jumping around.
- These are targets, not limits. Many existing files are thousands of lines long. Never
  split an existing file as part of a feature, and never block a review on size alone;
  propose a split separately.
- Generated files (exported graphs, generated scripts or data) are exempt. Change the
  generator, not its output.

## PHP

- Write code that runs on PHP 8.2. The distro may run any patched PHP 8.2 to 8.5 (8.2 on
  Debian 12, 8.4 on Debian 13), so lint on the runtime you deploy to. This template uses built-in extensions only.
- If the repository uses `declare(strict_types=1)`, add it to new files. Use explicit
  visibility (prefer `private`), parameter and return types, and the repository's naming
  case.
- Endpoints stay small; shared code goes in library files that only declare functions,
  constants and classes. Validate input, use parameterised queries and escape output. In
  this template: `require_id()`, `require_text()`, `db_query()` and `e()`.
- Check: `php -l` on every changed file, then the repository's existing tests or smoke
  checks.

## C++

- Own resources with objects (RAII) and smart pointers. No raw `new`/`delete` for ownership.
  A deliberately leaked singleton that lives for the whole process is fine; comment why.
- Only the game thread touches the game. Network calls run on workers and hand results back.
- Never let an exception escape a worker thread or a callback the engine calls. Catch it
  there, log it and fail that one request.
- Check: the repository's build for every architecture it ships. In this template,
  `client/scripts/build.ps1` builds x64 and x86.

## C

- Same threading and warning rules as C++.
- Use bounded string and memory functions (`snprintf`, sizes passed explicitly). Never
  `strcpy`, `strcat`, `sprintf` or `gets`.
- Free on every exit path; one cleanup block at the end of the function is easiest to check.
- Check every return value that can fail.

## C#

- A game module targets the framework the game or its loader supports (often an older .NET
  Framework). A separate server may target a current .NET. Keep the two projects separate.
- Only the game's main thread calls the game. Never block it on a network call.
- Catch every exception inside patches, hooks and engine callbacks; an escaped exception can
  crash or silently disable the mod.
- Treat nullable warnings as real. No `async void` except event handlers.
- Check: `dotnet build` (or the repository's build) with no new warnings, then its tests.

## Python

- Use the Python version the distro or the tool ships with. Pin requirements; add no new
  package without asking.
- Long-running workers listen on loopback only, have a health check and stop cleanly.
- Never pass secrets on the command line; read them from private config or the environment.
- Check: `python -m py_compile` on changed files, then the repository's tests.

## Game scripts (Papyrus, Lua, script XML, visual scripting)

- Keep scripts thin: read state, call the native or server side, apply results. No network
  or model logic in game scripts.
- Track the source files. Build compiled outputs from recorded inputs; never hand-edit them.
- Use the engine's own conventions and supported loader. Record the build route in
  `ports/<engine>/`.

## Other languages

- Same rules as everywhere else: game thread only for game calls, no blocking calls on it,
  untrusted model output, both action allowlists, a recorded build and check route.
- For Rust: build the library type the loader needs, keep `unsafe` to the engine interface
  with a `// SAFETY:` comment, and never let a panic cross into the game.
