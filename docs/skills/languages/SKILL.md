---
name: languages
description: File size limits and language rules for PHP, C, C++, Rust and other port languages in a KAGRENAC mod. Use before writing or reviewing code in any of them.
---

# Languages and file sizes

The server is PHP. The shared client is C++. A game port uses whatever its engine or loader
needs: C, C++, Rust, C# or a script language. These rules add to the
[code-style](../code-style/SKILL.md) skill.

## File and function size

- Aim for files under about 400 lines (PHP, scripts) or 800 lines (C, C++, Rust). Past that,
  split by feature, such as one file per endpoint or per game system. Do not split into many
  tiny files.
- Aim for a function to fit on one screen, about 60 lines. Longer is fine when it reads
  top to bottom without jumping around.
- These are signals, not hard limits. Do not split an existing large file as part of a
  feature change; propose it separately.

## All languages

- Follow the existing style of the file you are editing. Do not reformat code you did not
  change.
- Add no new dependency, package manager or framework unless the user asks.
- Match the game's architecture: a 32-bit game needs a 32-bit (x86) build, a 64-bit game an
  x64 build. Check the installed game, not a guess.
- Builds must have no warnings. Fix the cause; do not silence it.

## PHP (server)

- Plain PHP 8.2 with built-in extensions, as AGENTS.md says. Four-space indent, like the
  existing files.
- Endpoints at the top level stay small; shared code goes in `lib/`. Library files only
  declare functions, constants and classes.
- Validate input with `require_id()` and `require_text()`. Query only through `db_query()`
  with parameters. Escape output in the dashboard with `e()`.
- Check: `php -l` on every changed file, then the smoke checks.

## C++ (client and C++ ports)

- C++17 with the Windows SDK and the bundled JSON header; see
  [client/AGENTS.md](../../../client/AGENTS.md).
- Own resources with objects (RAII) and smart pointers. No raw `new`/`delete` for ownership.
- Only the game thread touches the game. Network calls run on workers and hand results back.
- Never let an exception escape a worker thread or a callback the engine calls. Catch it
  there, log it and fail that one request.
- Check: `client/scripts/build.ps1` builds x64 and x86 with no warnings (`/W4`).

## C

- Same threading and warning rules as C++.
- Use bounded string and memory functions (`snprintf`, sizes passed explicitly). Never
  `strcpy`, `strcat`, `sprintf` or `gets`.
- Free on every exit path; one cleanup block at the end of the function is easiest to check.
- Check every return value that can fail.

## Rust

- Build the mod as the library type the loader needs (usually `cdylib`) for the game's
  architecture.
- Keep `unsafe` to the engine and loader interface. Give each `unsafe` block a `// SAFETY:`
  comment saying why it is sound.
- Never let a panic cross into the game: wrap every exported function in
  `std::panic::catch_unwind` and return an error instead. Do not set `panic = "abort"`, which
  makes that catch impossible.
- No `unwrap()` or `expect()` on data from the game, the network or files. Return an error.
- Check: `cargo fmt --check`, `cargo clippy -- -D warnings` and `cargo build --release` for the
  game's target.

## Other port languages (C#, Lua, game scripts)

- Use the engine's own conventions and its supported loader. Record the build route in
  `ports/<engine>/`.
- Keep the same rules as everywhere else: game thread only for game calls, no blocking calls
  on it, untrusted model output, both action allowlists.
- Check: the port's own build and the checks it records in `ports/<engine>/`.
