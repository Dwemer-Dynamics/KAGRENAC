<?php

/**
 * Reaches the connected game from any PHP process, through the doorbell process on this server.
 *
 * This hop never leaves the server. The game itself connects to the public address, from any computer.
 */
declare(strict_types=1);

namespace Mod\Drivers\GameLink;

use Mod\Lib\AppConfig;
use Mod\Lib\Logger;

final class GameLink {
    /**
     * Tells the game that a line is ready. A missed ring is not a problem: the line waits in the messages table and the
     * game asks for waiting lines whenever its connection is down.
     */
    public static function notify(int $messageId, string $requestId): void {
        $reply = self::send('/notify', ['message_id' => $messageId, 'request_id' => $requestId], 1000);
        if (($reply['ok'] ?? false) !== true) {
            Logger::warning('GameLink', 'Doorbell did not ring', ['message_id' => $messageId, 'reason' => $reply['error'] ?? 'unreachable']);
        }
    }

    /**
     * Asks the game one question and waits for the answer.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public static function rpc(string $method, array $params, int $timeoutMs): array {
        $reply = self::send('/rpc', ['method' => $method, 'params' => (object) $params, 'timeout_ms' => $timeoutMs], $timeoutMs + 500);
        if (($reply['ok'] ?? false) !== true) {
            throw new GameLinkException((string) ($reply['error'] ?? 'doorbell_down'));
        }

        return (array) $reply['result'];
    }

    /**
     * Returns whether the doorbell runs and whether a game is connected to it.
     *
     * @return array{running: bool, game_connected: bool}
     */
    public static function status(): array {
        $reply = self::send('/health', [], 1000);

        return ['running' => $reply !== null, 'game_connected' => (bool) ($reply['game_connected'] ?? false)];
    }

    /** Posts to the doorbell's internal routes. Returns null when it does not run. */
    private static function send(string $path, array $body, int $timeoutMs): ?array {
        $curl = curl_init('http://127.0.0.1:' . AppConfig::doorbellPort() . $path);
        curl_setopt_array($curl, [
            CURLOPT_POSTFIELDS => json_encode((object) $body, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Internal-Key: ' . AppConfig::internalKey()],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 500,
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_PROXY => '',
        ]);
        $reply = json_decode((string) curl_exec($curl), true);

        return is_array($reply) ? $reply : null;
    }
}
