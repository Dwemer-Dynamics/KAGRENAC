---
name: realtime-and-streaming
description: Rules for WebSockets, push signals, streamed model or voice output, and remote calls into the game. Use when adding or changing any persistent connection, stream or game call with a timeout.
---

# Realtime and streaming

This template uses plain HTTP request and reply today, and adds no sockets, queues or
background work unless the user asks. Apply these rules when a mod has or adds a socket, a
streamed reply or calls from the server into the game.

## Design

- Prefer a "doorbell": the socket says only that a message with an ID is ready. The client
  then fetches the message once over the normal authenticated HTTP API. Never rely on the
  socket having delivered anything.
- Remote calls into the game use an allowlist of named methods, like actions do.
- Listeners used only inside the machine bind to loopback. Anything reachable from the
  network needs authentication.

## Limits

- Every wait has a deadline and a cap. The server clamps any timeout a client asks for.
- Bound everything: frame size, body size, pending calls and queue length. When full, refuse
  with a clear "busy" error; do not buffer without limit.
- Detect dead peers with a heartbeat or read timeout, and clear the "open" state on close.
- Reconnect with backoff, then fetch anything pending.

## Cancel and stale results

- Check for cancellation between stream chunks, at least every 100 ms or so. Cancelled
  output is never spoken, saved or delivered.
- Drop results from an older session, generation or connection. When a game reconnects, the
  newest connection wins.
- A stream that ends without its normal finish (no finish reason, a provider error, partial
  JSON) is a failure. Do not speak or save it.

## Threads

- Never send on the network or block inside an audio, render or game-thread callback. Hand
  the work to a bounded worker queue.
- Never log transcripts, prompts or audio from a stream.

## Check

- Cancel in the middle of a stream (use a mock delay) and confirm nothing is spoken or saved.
- Kill the socket mid-request and confirm the reply still arrives through the fetch.
- Reconnect mid-request and confirm the old result is dropped.
- Send a timeout above the cap and an oversized frame; both are refused.
- Run a truncated stream fixture; it is treated as a failure.
- `ss -ltnp` shows internal listeners on 127.0.0.1 only.
