# Ports

One folder per engine or loader: `ports/<engine>/`. It holds the plugin that connects your game to
`DialogueRuntime`.

Start with a plan in `ports/<engine>/PLAN.md`. [Game integration](../../docs/game-integration.md) says what goes into it.
Then write the plugin with the [game adapter guide](../../docs/game-adapter.md).

- Build outside the source folder, like the client.
- Do not commit game files, SDKs you may not share, or built DLLs.
- Note where each library comes from in [the notices](../THIRD_PARTY_NOTICES.md).
