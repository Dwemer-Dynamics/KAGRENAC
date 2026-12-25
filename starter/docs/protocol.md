# Protocol

How the game and the server talk. This is protocol version 2. Change this page, the client and the server together, in
one pull request.

- [In Short](#in-short)
- [Addresses](#addresses)
- [Rules For Every Message](#rules-for-every-message)
- [Dialogue](#dialogue)
- [Events](#events)
- [Speech Input](#speech-input)
- [Doorbell](#doorbell)
- [Questions To The Game](#questions-to-the-game)
- [Health](#health)
- [Error Codes](#error-codes)

## In Short

```mermaid
sequenceDiagram
    participant Game
    participant Server
    Game->>Server: POST dialogue/request
    Server-->>Game: 202 accepted
    Server->>Game: doorbell: rpc.request (optional)
    Game->>Server: doorbell: rpc.response
    Server->>Game: doorbell: message_available
    Game->>Server: GET messages/{id} (and its audio)
    Game->>Server: POST dialogue/spoken: started
    Game->>Server: POST dialogue/spoken: finished
```

1. The game sends what the player said and gets an answer at once: accepted.
2. The server writes the reply line by line. Each line is stored before anything else happens.
3. The doorbell tells the game that a line is ready. The game fetches it once.
4. The game says what was really heard. Only heard lines become part of the NPC's history.

The doorbell only makes things faster. Without it, the game asks `GET v1/messages` and nothing is lost.

## Addresses

All addresses are below `<server_url>/api/`. `server_url` is in the client's `config.json`.

| Address | Does |
| --- | --- |
| `GET health.php` | Tells whether the server is ready. The only address without a token. |
| `POST v1/dialogue/request` | The player says something. |
| `POST v1/dialogue/spoken` | Tells what the player heard. |
| `POST v1/dialogue/cancel` | Ends replies. |
| `GET v1/messages?session_id=` | Lists up to 20 waiting lines. |
| `GET v1/messages/{id}?session_id=` | Hands over one line, once. |
| `GET v1/messages/{id}/audio?session_id=` | The line's voice as a WAV file, after the line was handed over. |
| `POST v1/events/record` | Something happened in the game. |
| `POST v1/speech/transcribe` | Turns a recording into text. |
| `GET v1/ws` (WebSocket) | The doorbell. |

The dashboard has its own addresses: [Dashboard API](../server/api/v1/ui/README.md).

## Rules For Every Message

- Send `Authorization: Bearer <token>` with everything except the health check.
- JSON requests are at most 64 KB and always carry `protocol` (2), `type` and `session_id`.
- Replies are `{"protocol":2,"ok":true,…}` or `{"protocol":2,"ok":false,"error":{"code","message"}}`.
- Everything the game sends is checked. Facts and events reach the model quoted as data, not as instructions.
- Nobody repeats a request by itself. A repeat could cost money or say a line twice.

| Field | Allowed |
| --- | --- |
| Ids | 1 to 64 of `A-Z a-z 0-9 _ . : -`; `request_id` has at least 8 |
| Names | Up to 120 characters, one line |
| Dialogue text | Up to 2000 characters; line breaks are fine |
| `game_time` | Whole number from 0; the game's own clock, growing within a save. Leave it out when there is none. |
| `session_time` | Optional: the `game_time` at which the session began, which is when the loaded save was made |
| Facts | Up to 40. Keys: 1 to 64 of `A-Z a-z 0-9 _ . : -` and spaces. Values: text up to 500 characters, numbers, true or false |
| Lists of names | Up to 40 names of 1 to 40 characters from `A-Z a-z 0-9 _ .` |

A **session** is one stretch of play. When the game starts and after every loaded save, start a new `session_id` and
[cancel](#stop) the old one. With the first message of a session, the server forgets everything that happened later than
its `session_time`, or its `game_time` when that is missing. That is how loading a save takes the NPCs back too. Send
`session_time` with every request and event; only the first one of a session counts.

An NPC's **id** must be the same in every save and session. Its history hangs on it.

## Dialogue

### The Player Says Something

`POST v1/dialogue/request`

```json
{
  "protocol": 2,
  "type": "dialogue.request",
  "request_id": "b2f0c1de-41",
  "session_id": "s-20260101-1",
  "game_time": 1234,
  "session_time": 1200,
  "npc": { "id": "npc_guide", "name": "Guide" },
  "player": { "name": "Alex" },
  "input_mode": "text",
  "text": "Can you wave to them?",
  "context": { "location": "Market Square", "weather": "Rain" },
  "capabilities": { "offered_actions": ["wave"], "rpc_methods": ["npc.snapshot"] }
}
```

- `input_mode` is `text`, `voice`, or `event` when the text describes something the NPC should react to.
- `offered_actions` lists what this NPC can do right now.
- `rpc_methods` lists the questions this game can answer.
- `chain_id` is optional and groups requests that belong together. It is the `request_id` by default.

The answer is `202` with `{"type":"dialogue.accepted","request_id":…}`. Nothing is written yet at that point.

A new request for the same NPC and session ends the older one.

### A Line Is Ready

`GET v1/messages/42?session_id=s-20260101-1`

```json
{
  "protocol": 2,
  "ok": true,
  "type": "dialogue.result",
  "message_id": 42,
  "request_id": "b2f0c1de-41",
  "session_id": "s-20260101-1",
  "chain_id": "b2f0c1de-41",
  "npc_id": "npc_guide",
  "segment": { "index": 1, "count": 2 },
  "text": "There, I waved.",
  "actions": [{ "name": "wave" }],
  "audio": "v1/messages/42/audio?session_id=s-20260101-1"
}
```

- `segment.index` starts at 0. Play lines in this order. `count` is null until the last line.
- `actions` is only filled on the last line. It holds only actions that the game offered **and** the player allowed.
- `audio` is an address below `api/`. It is missing when the line has no voice. The voice is made before the line is
  announced, so it is always ready.
- A failed reply ends with a last line that has empty text and `"error":{"code","message"}`. Show the message.
- `404 unknown_message` means the line was already handed over, was cancelled or belongs to another session. Skip it.

### What The Player Heard

`POST v1/dialogue/spoken`

```json
{ "protocol": 2, "type": "dialogue.spoken", "session_id": "s-20260101-1", "message_id": 42, "status": "finished", "game_time": 1236 }
```

| `status` | Send It When |
| --- | --- |
| `started` | The line appears or its voice begins |
| `finished` | It ended |
| `interrupted` | It was cut short |
| `skipped` | It was never shown |

A skipped line does not become history. The NPC never remembers saying something nobody heard.

### Stop

`POST v1/dialogue/cancel` with `type` `dialogue.cancel` and `session_id`. Add `npc_id`, `request_id` or `chain_id` to end
only those replies. Without any of them, everything in the session ends. The answer has the number of `cancelled`
requests that were still being answered. A cancelled line is never handed over.

## Events

`POST v1/events/record` with `type` `game.event`, `session_id`, `player` and `text` (up to 500 characters, one line).
Add `npc` when only that NPC knows about it; without it, every NPC does. The answer is `201`.

Events cost nothing. They wait in the history and the NPC knows them at the next conversation. To make an NPC react
right away, send a dialogue request with `input_mode` `event`.

## Speech Input

`POST v1/speech/transcribe` with the WAV file as the body, up to 10 MB. The answer is
`{"type":"speech.transcript","text":"…"}`. Put the text in the player's input box and let them send it.

## Doorbell

Open a WebSocket at `<server_url>/api/v1/ws` with the same `Authorization` header. The web server passes it on to
`bin/notify-server.php`.

- The newest connection replaces the older one. One server serves one running game.
- The server pings every 25 seconds. Answer pings. A silent connection is closed after 60 seconds.
- Messages are JSON text, unfragmented, up to 1 MB.
- When the connection breaks, connect again after a short pause that grows, and ask `GET v1/messages` once.

```json
{ "type": "message_available", "message_id": 42, "request_id": "b2f0c1de-41" }
```

## Questions To The Game

The server asks over the doorbell. The game answers on its main thread, so it may read the engine.

```json
{ "type": "rpc.request", "id": 7, "method": "npc.snapshot", "params": { "npc_id": "npc_guide" }, "timeout_ms": 1500 }
```

```json
{ "type": "rpc.response", "id": 7, "ok": true, "result": { "health": "80", "mood": "calm" } }
```

```json
{ "type": "rpc.response", "id": 7, "ok": false, "error": { "code": "not_found" } }
```

| Method | Parameters | Answer |
| --- | --- | --- |
| `npc.snapshot` | `npc_id` | Facts about the NPC right now |
| `player.snapshot` | none | Facts about the player right now |

- The server only asks for methods the game listed in `rpc_methods`, and only when **Ask The Game For Details** is on.
- `result` holds facts, with the limits above.
- Error codes: `unknown_method`, `bad_params`, `not_found`, `not_in_game`, `busy`, `internal_error`.
- Up to 16 questions wait at once. A late answer is dropped and the reply goes on without it.

## Health

`GET health.php`

```json
{
  "protocol": 2,
  "ok": true,
  "service": "example-mod-server",
  "server_version": "0.1.0",
  "protocols": [2],
  "schema": 1,
  "capabilities": ["dialogue", "doorbell", "game_rpc", "events", "speech_input"],
  "rpc_methods": ["npc.snapshot", "player.snapshot"]
}
```

A client checks that `protocols` has its own version before it goes on. `rpc_methods` lists what this server may ask.

## Error Codes

| Status | Codes |
| --- | --- |
| 400 | `bad_json`, `bad_request`, `bad_audio`, `unsupported_protocol` |
| 401 | `unauthorized` |
| 403 | `forbidden` |
| 404 | `not_found`, `unknown_message` |
| 405 | `method_not_allowed` |
| 409 | `duplicate_request`, `in_use` |
| 413 | `too_large` |
| 500 | `internal_error`, `server_not_configured` |
| 502 | `llm_unavailable`, `tts_unavailable`, `stt_unavailable` |
| 503 | `database_unavailable`, `not_migrated`, `not_ready`, `not_installed` |

Programs look at the code. People read the message.
