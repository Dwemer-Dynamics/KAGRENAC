<?php

/**
 * The doorbell process: holds the game's WebSocket, rings it when a line is ready and passes questions to the game.
 *
 * One port on this server serves both sides. The web server forwards the game's WebSocket to /ws, which needs the
 * game's token. PHP processes post to /health, /notify and /rpc, which need the internal key. Nothing is stored here:
 * restarting this process never loses a line.
 */
declare(strict_types=1);

namespace Mod\Drivers\GameLink;

use Mod\Lib\Logger;
use RuntimeException;
use Throwable;

final class Doorbell {
    private const MAX_BYTES = 1048576;
    private const MAX_CONNECTIONS = 64;
    private const MAX_PENDING = 16;
    private const REQUEST_SECONDS = 5;
    private const PING_SECONDS = 25;
    private const LOST_SECONDS = 60;
    private const WEBSOCKET_GUID = '258EAFA5-E914-47DA-95CA-C5AB0DC85B11';

    /** @var resource */
    private $listener;
    private bool $running = true;
    private int $nextRpcId = 1;
    private ?int $game = null;
    private float $lastPing = 0.0;

    /** @var array<int, array{socket: resource, in: string, out: string, websocket: bool, closing: bool, heard: float}> */
    private array $connections = [];

    /** @var array<int, array{caller: int, game: int, deadline: float}> Questions waiting for the game's answer. */
    private array $pending = [];

    /** @param string $token The game's token. */
    public function __construct(int $port, private readonly string $token, private readonly string $internalKey) {
        $listener = stream_socket_server("tcp://127.0.0.1:{$port}", $code, $message);
        if ($listener === false) {
            throw new RuntimeException("Cannot listen on port {$port}: {$message}");
        }
        stream_set_blocking($listener, false);
        $this->listener = $listener;
    }

    /** Ends the loop after the current step. */
    public function stop(): void {
        $this->running = false;
    }

    /**
     * Serves connections until stopped. One loop does everything, so nothing in it may wait.
     */
    public function run(): void {
        while ($this->running) {
            $read = [-1 => $this->listener];
            $write = [];
            foreach ($this->connections as $id => $connection) {
                $read[$id] = $connection['socket'];
                if ($connection['out'] !== '') {
                    $write[$id] = $connection['socket'];
                }
            }
            $except = null;
            // A signal interrupts the wait; the loop then sees that it should stop.
            if (@stream_select($read, $write, $except, 0, 200000) === false) {
                continue;
            }
            foreach (array_keys($read) as $id) {
                try {
                    $id === -1 ? $this->accept() : $this->receive($id);
                } catch (Throwable $error) {
                    Logger::exception('Doorbell', 'Connection failed', $error);
                    if ($id !== -1) {
                        $this->close($id);
                    }
                }
            }
            foreach (array_keys($write) as $id) {
                $this->flush($id);
            }
            $this->checkTime();
        }
        foreach (array_keys($this->connections) as $id) {
            $this->close($id);
        }
        fclose($this->listener);
    }

    /** Accepts one new connection. */
    private function accept(): void {
        $socket = @stream_socket_accept($this->listener, 0);
        if ($socket === false) {
            return;
        }
        if (count($this->connections) >= self::MAX_CONNECTIONS) {
            fclose($socket);

            return;
        }
        stream_set_blocking($socket, false);
        $this->connections[(int) $socket] = [
            'socket' => $socket, 'in' => '', 'out' => '', 'websocket' => false, 'closing' => false, 'heard' => microtime(true),
        ];
    }

    /** Reads what arrived and handles every complete request or WebSocket frame in it. */
    private function receive(int $id): void {
        // Handling another connection in this round may have closed this one.
        if (!isset($this->connections[$id])) {
            return;
        }
        $chunk = @fread($this->connections[$id]['socket'], 65536);
        if ($chunk === false || ($chunk === '' && feof($this->connections[$id]['socket']))) {
            $this->close($id);

            return;
        }
        $this->connections[$id]['in'] .= $chunk;
        $this->connections[$id]['heard'] = microtime(true);
        if (strlen($this->connections[$id]['in']) > self::MAX_BYTES + 16384) {
            $this->close($id);

            return;
        }
        if (!$this->connections[$id]['websocket']) {
            $this->handleHttp($id);
        }
        while (isset($this->connections[$id]) && $this->connections[$id]['websocket'] && $this->handleFrame($id)) {
        }
    }

    /**
     * Handles a complete HTTP request: the game's upgrade to a WebSocket, or an internal call.
     */
    private function handleHttp(int $id): void {
        $in = $this->connections[$id]['in'];
        $end = strpos($in, "\r\n\r\n");
        if ($end === false || $this->connections[$id]['closing']) {
            if (strlen($in) > 16384) {
                $this->close($id);
            }

            return;
        }
        $lines = explode("\r\n", substr($in, 0, $end));
        $path = strtok((string) (explode(' ', array_shift($lines))[1] ?? ''), '?');
        $headers = [];
        foreach ($lines as $line) {
            [$name, $value] = explode(':', $line, 2) + [1 => ''];
            $headers[strtolower($name)] = trim($value);
        }
        if ($path === '/ws') {
            $this->connections[$id]['in'] = substr($in, $end + 4);
            $this->openWebSocket($id, $headers);

            return;
        }
        $length = (int) ($headers['content-length'] ?? 0);
        $body = substr($in, $end + 4);
        if (!hash_equals($this->internalKey, $headers['x-internal-key'] ?? '')) {
            $this->answer($id, 403, ['ok' => false, 'error' => 'forbidden']);
        } elseif ($length < 0 || $length > self::MAX_BYTES) {
            $this->answer($id, 400, ['ok' => false, 'error' => 'bad_request']);
        } elseif (strlen($body) >= $length) {
            $decoded = $length === 0 ? [] : json_decode(substr($body, 0, $length), true);
            if (!is_array($decoded)) {
                $this->answer($id, 400, ['ok' => false, 'error' => 'bad_json']);
            } else {
                $this->handleInternal($id, (string) $path, $decoded);
            }
        }
    }

    /**
     * Turns a connection into the game's WebSocket. The newest game replaces an older one, so a restarted game never
     * waits for its old connection to be noticed as lost.
     */
    private function openWebSocket(int $id, array $headers): void {
        $key = $headers['sec-websocket-key'] ?? '';
        if (!hash_equals("Bearer {$this->token}", $headers['authorization'] ?? '')) {
            $this->answer($id, 401, ['ok' => false, 'error' => 'unauthorized']);

            return;
        }
        if (strtolower($headers['upgrade'] ?? '') !== 'websocket' || $key === '') {
            $this->answer($id, 400, ['ok' => false, 'error' => 'bad_request']);

            return;
        }
        if ($this->game !== null) {
            $this->close($this->game);
        }
        $this->connections[$id]['websocket'] = true;
        $this->connections[$id]['out'] = "HTTP/1.1 101 Switching Protocols\r\nUpgrade: websocket\r\nConnection: Upgrade\r\n"
            . 'Sec-WebSocket-Accept: ' . base64_encode(sha1($key . self::WEBSOCKET_GUID, true)) . "\r\n\r\n";
        $this->game = $id;
        $this->flush($id);
        Logger::info('Doorbell', 'Game connected');
    }

    /** Answers an internal call. A question to the game is answered later, by the game or by its deadline. */
    private function handleInternal(int $id, string $path, array $body): void {
        if ($path === '/health') {
            $this->answer($id, 200, ['ok' => true, 'game_connected' => $this->game !== null]);
        } elseif ($path !== '/notify' && $path !== '/rpc') {
            $this->answer($id, 404, ['ok' => false, 'error' => 'not_found']);
        } elseif ($this->game === null) {
            $this->answer($id, 503, ['ok' => false, 'error' => 'no_game_client']);
        } elseif ($path === '/notify') {
            if (!is_int($body['message_id'] ?? null) || !is_string($body['request_id'] ?? null)) {
                $this->answer($id, 400, ['ok' => false, 'error' => 'bad_request']);

                return;
            }
            $this->sendFrame($this->game, 1, (string) json_encode([
                'type' => 'message_available', 'message_id' => $body['message_id'], 'request_id' => $body['request_id'],
            ]));
            $this->answer($id, 200, ['ok' => true]);
        } elseif (count($this->pending) >= self::MAX_PENDING) {
            $this->answer($id, 503, ['ok' => false, 'error' => 'busy']);
        } else {
            $timeout = $body['timeout_ms'] ?? null;
            if (!is_string($body['method'] ?? null) || !is_array($body['params'] ?? null) || (!is_int($timeout) && !is_float($timeout)) || $timeout <= 0) {
                $this->answer($id, 400, ['ok' => false, 'error' => 'bad_request']);

                return;
            }
            $rpcId = $this->nextRpcId++;
            $this->pending[$rpcId] = [
                'caller' => $id, 'game' => $this->game, 'deadline' => microtime(true) + $timeout / 1000,
            ];
            // The caller waits, so its request must not be read again.
            $this->connections[$id]['closing'] = true;
            $this->sendFrame($this->game, 1, (string) json_encode([
                'type' => 'rpc.request', 'id' => $rpcId, 'method' => $body['method'], 'params' => $body['params'],
                'timeout_ms' => $timeout,
            ], JSON_UNESCAPED_SLASHES));
        }
    }

    /**
     * Handles one complete WebSocket frame. Returns false when more bytes are needed.
     *
     * Clients must mask their frames. A message in several frames is refused: the game's answers are small.
     */
    private function handleFrame(int $id): bool {
        $in = $this->connections[$id]['in'];
        if (strlen($in) < 2) {
            return false;
        }
        $opcode = ord($in[0]) & 0x0F;
        $length = ord($in[1]) & 0x7F;
        $offset = [126 => 4, 127 => 10][$length] ?? 2;
        if (strlen($in) < $offset + 4) {
            return false;
        }
        if ($length >= 126) {
            $length = unpack($length === 126 ? 'n' : 'J', substr($in, 2, $offset - 2))[1];
        }
        if ((ord($in[1]) & 0x80) === 0 || (ord($in[0]) & 0x80) === 0 || $length < 0 || $length > self::MAX_BYTES) {
            $this->close($id);

            return false;
        }
        if (strlen($in) < $offset + 4 + $length) {
            return false;
        }
        $mask = substr($in, $offset, 4);
        $payload = substr($in, $offset + 4, $length);
        $payload ^= substr(str_repeat($mask, intdiv($length, 4) + 1), 0, $length);
        $this->connections[$id]['in'] = substr($in, $offset + 4 + $length);
        match ($opcode) {
            1 => $this->handleAnswer($id, json_decode($payload)),
            8 => $this->close($id),
            9 => $this->sendFrame($id, 10, $payload),
            default => null,
        };

        return true;
    }

    /** Passes the game's answer to the process that asked. Unknown or late answers are ignored. */
    private function handleAnswer(int $id, mixed $message): void {
        $rpcId = $message->id ?? null;
        if (($message->type ?? '') !== 'rpc.response' || !is_int($rpcId) || ($this->pending[$rpcId]['game'] ?? null) !== $id) {
            return;
        }
        $caller = $this->pending[$rpcId]['caller'];
        unset($this->pending[$rpcId]);
        if (($message->ok ?? false) === true) {
            $this->answer($caller, 200, ['ok' => true, 'result' => is_object($message->result ?? null) ? $message->result : (object) []]);
        } else {
            $code = is_string($message->error->code ?? null) ? $message->error->code : 'internal_error';
            $this->answer($caller, 502, ['ok' => false, 'error' => $code]);
        }
    }

    /** Sends an HTTP reply and closes the connection once it is written. */
    private function answer(int $id, int $status, array $body): void {
        if (!isset($this->connections[$id])) {
            return;
        }
        $json = (string) json_encode($body, JSON_UNESCAPED_SLASHES);
        $this->connections[$id]['closing'] = true;
        $this->connections[$id]['out'] .= "HTTP/1.1 {$status} Reply\r\nContent-Type: application/json\r\nContent-Length: "
            . strlen($json) . "\r\nConnection: close\r\n\r\n{$json}";
        $this->flush($id);
    }

    /** Queues one unmasked WebSocket frame. */
    private function sendFrame(int $id, int $opcode, string $payload): void {
        $length = strlen($payload);
        $size = match (true) {
            $length < 126 => chr($length),
            $length < 65536 => chr(126) . pack('n', $length),
            default => chr(127) . pack('J', $length),
        };
        $this->connections[$id]['out'] .= chr(0x80 | $opcode) . $size . $payload;
        $this->flush($id);
    }

    /** Writes as much as the socket takes now; the loop writes the rest later. */
    private function flush(int $id): void {
        if (!isset($this->connections[$id]) || $this->connections[$id]['out'] === '') {
            return;
        }
        $written = @fwrite($this->connections[$id]['socket'], $this->connections[$id]['out']);
        if ($written === false || strlen($this->connections[$id]['out']) > 4 * self::MAX_BYTES) {
            $this->close($id);

            return;
        }
        $this->connections[$id]['out'] = substr($this->connections[$id]['out'], $written);
        if ($this->connections[$id]['out'] === '' && $this->connections[$id]['closing'] && !$this->isWaiting($id)) {
            $this->close($id);
        }
    }

    /** Tells whether a caller still waits for the game's answer. */
    private function isWaiting(int $caller): bool {
        return in_array($caller, array_column($this->pending, 'caller'), true);
    }

    /** Ends overdue questions, slow requests and lost games, and keeps the game's connection open with a ping. */
    private function checkTime(): void {
        $now = microtime(true);
        foreach ($this->pending as $rpcId => $question) {
            if ($now >= $question['deadline']) {
                unset($this->pending[$rpcId]);
                $this->answer($question['caller'], 504, ['ok' => false, 'error' => 'timeout']);
            }
        }
        foreach ($this->connections as $id => $connection) {
            $limit = $connection['websocket'] ? self::LOST_SECONDS : self::REQUEST_SECONDS;
            if ($now - $connection['heard'] > $limit && !$this->isWaiting($id)) {
                $this->close($id);
            }
        }
        if ($this->game !== null && $now - $this->lastPing > self::PING_SECONDS) {
            $this->lastPing = $now;
            $this->sendFrame($this->game, 9, '');
        }
    }

    /** Closes a connection. When it was the game's, every open question ends at once. */
    private function close(int $id): void {
        if (!isset($this->connections[$id])) {
            return;
        }
        $socket = $this->connections[$id]['socket'];
        unset($this->connections[$id]);
        fclose($socket);
        if ($this->game === $id) {
            $this->game = null;
            Logger::info('Doorbell', 'Game disconnected');
        }
        foreach ($this->pending as $rpcId => $question) {
            if ($question['game'] === $id) {
                unset($this->pending[$rpcId]);
                $this->answer($question['caller'], 503, ['ok' => false, 'error' => 'game_client_disconnected']);
            } elseif ($question['caller'] === $id) {
                unset($this->pending[$rpcId]);
            }
        }
    }
}
