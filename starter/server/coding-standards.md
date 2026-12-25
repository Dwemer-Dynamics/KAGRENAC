# Coding Standards

Code must show its purpose and its flow. Someone who opens a file for the first time should understand it from top to
bottom.

## Files

- Start every PHP file with a comment about its purpose, then `declare(strict_types=1);`.
- One class per file, named like the file.
- Entry points (`api/`, `bin/`, `ui/public/`) only put things together. The work is in managers.
- Do not split code into many tiny functions. A function used once needs a reason, such as a long method that reads
  better in two parts. Keep it next to its caller.

## Names

| What | How |
| --- | --- |
| Classes | `PascalCase` |
| Methods and variables | `camelCase` |
| Constants | `UPPER_SNAKE` |
| Tables and columns | `snake_case` |
| Lists | Plural: `$messages` |

Say what a thing is. Avoid abbreviations and jargon.

## Form

- PSR-12 with 4 spaces, but the opening brace stays on the same line, for classes and methods too.
- Lines up to 160 characters.
- Every method states its visibility. Prefer `private`.
- Every method has a short comment about its intent. Do not repeat the signature.
- Types on every parameter, property and return value.
- Leave early instead of nesting.

## Behavior

- Check input where it comes in, with `Fields` and `ApiRequest`. Behind that, trust the types.
- Throw `ApiError` for problems the caller can understand. Everything else is a bug and goes to the log.
- Never hide an error. A caught error is either handled or logged.
- Do not use `function_exists` or `class_exists`. The requirements are fixed.
- Log with `Logger`. Never log tokens, keys, prompts or what the player said.
- No code that is commented out, unused or there just in case.

## Database

- One new migration file per change. Never edit one that was released.
- Every query in a DAO in `core/dbmanager/dao/`. Always with bound parameters.
- Limit every list.

## Text

Simple English, short sentences. Tell the player what happened and what to do.
