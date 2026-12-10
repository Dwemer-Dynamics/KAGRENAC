---
name: setup-providers-and-voice
description: Get an LLM provider key onto the deployed server privately, choose the model, test it, and add PocketTTS voice or Parakeet speech input when asked. Use for PROJECT.md stages 4 and 5.
---

# Set up providers and voice

Needs a deployed server ([start-a-mod](../start-a-mod/SKILL.md)). Full reference:
[getting-started, Configure providers, voice and actions](../../getting-started.md#configure-providers-voice-and-actions)
and [CONNECTORS.md](../../../CONNECTORS.md).

## The key

- Recommended start: an OpenRouter account and key, with `google/gemma-4-31b-it` for
  dialogue. Reuse a provider the user already has if they prefer.
- **Never ask for or accept a key in chat.** The user pastes it on the dashboard, or names
  a private config to reuse with `configure -ReuseProviderFrom <path>` (OpenRouter LLM key
  only).
- Dashboard address for a new mod: `http://127.0.0.1:19000/<Name>Server/` (it opens `ui/`).
  `<Name>Server` is `server_folder` in `dwemer-mod.json`; `new` and `deploy` print this base
  address.
- The user opens **Configuration > API keys**, pastes the key in the `llm.api_key` slot
  and presses **Save keys**. The key is never shown again.

## Configure

Start actionless on both sides:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\project.ps1 configure -WslDistro <distro> `
  -LlmProvider openrouter -LlmModel google/gemma-4-31b-it -AllowedActions none
```

`-LlmProvider` accepts `openrouter`, `dwemerllm` or `mock`. Other modes (`openai`, `local`)
are set on **Configuration > LLM**. Repeating the same settings writes nothing.

## Test (stage 4)

- Only with the user's go-ahead; a test may cost money.
- Text only: **Configuration > LLM > Send test**. It shows a reply and its time, or a short
  reason such as `HTTP 401`.
- `configure -TestProviders` makes one real turn **and** one speech call. Use it only when
  voice is enabled and wanted.

## Voice (stage 5, only when asked)

1. Check the service first. In the DwemerDistro launcher, PocketTTS and Parakeet must be
   installed and started. `project.ps1 doctor` reports whether PocketTTS answers on port 8086.
2. Text-to-speech: `configure -Tts pockettts -TtsVoice alba`. It refuses and changes nothing
   when nothing answers on port 8086.
3. Speech input (Parakeet, port 8022) only when the user asked for it. Enable it on
   **Configuration > Voice**.
4. Test on **Configuration > Voice**: **Speak** must be heard by the user; **Transcribe**
   takes a short WAV file. A generated WAV is not heard voice.

## Optional extras that add paid calls

Profiles, memory and vector search are not needed for a basic mod. Automatic notes, fact
proposals and paid embeddings make extra provider calls
([SETUP.md, section 5b](../../../SETUP.md#5b-profiles-memory-and-tracing-optional)).
Turn them on only when the user asks.

## Record

Stage 4 is `done` after a real reply from the chosen provider. Stage 5 is `done` only when
the user heard PocketTTS, or `not wanted`. Name the provider, never the key, in
[PROJECT.md](../../../PROJECT.md).
