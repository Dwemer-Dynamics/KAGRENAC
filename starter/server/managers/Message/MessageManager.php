<?php

/**
 * Delivers lines: stores each one, rings the game, and hands it over once.
 */
declare(strict_types=1);

namespace Mod\Managers\Message;

use Mod\Core\DbManager\Dao\HistoryDAO;
use Mod\Core\DbManager\Dao\MessageDAO;
use Mod\Core\DbManager\Database;
use Mod\Drivers\GameLink\GameLink;
use Mod\Lib\ApiError;
use Mod\Managers\Plugin\PluginManager;

final class MessageManager {
    /**
     * Publishes one line and rings the game. Returns false when the request was replaced or cancelled meanwhile.
     *
     * @param list<array{name: string}> $actions
     */
    public static function publish(
        string $requestId,
        int $index,
        ?int $count,
        string $text,
        ?string $audio = null,
        array $actions = [],
        ?string $errorCode = null
    ): bool {
        $id = MessageDAO::publish($requestId, $index, $count, $text, $audio, $actions, $errorCode);
        if ($id !== null) {
            GameLink::notify($id, $requestId);
        }

        return $id !== null;
    }

    /**
     * Hands a line to the game and returns it in the shape of docs/protocol.md.
     *
     * @return array<string, mixed>
     */
    public static function deliver(int $id, string $sessionId): array {
        $line = MessageDAO::deliver($id, $sessionId);
        if ($line === null) {
            throw new ApiError(404, 'unknown_message', 'This line does not exist, was already delivered, or was cancelled.');
        }
        $result = [
            'type' => 'dialogue.result',
            'message_id' => $line['id'],
            'request_id' => $line['request_id'],
            'session_id' => $line['session_id'],
            'chain_id' => $line['chain_id'],
            'npc_id' => $line['game_key'],
            'segment' => ['index' => $line['segment_index'], 'count' => $line['segment_count']],
            'text' => $line['text'],
            'actions' => $line['actions'],
        ];
        if ($line['has_audio']) {
            // Relative to the api/ address, because the game may reach this server under another name.
            $result['audio'] = "v1/messages/{$id}/audio?session_id=" . rawurlencode($sessionId);
        }
        if ($line['error_code'] !== null) {
            $result['error'] = ['code' => $line['error_code'], 'message' => 'The reply could not be made. See Activity on the dashboard.'];
        }

        return $result;
    }

    /**
     * Stores what the game did with a line. A line the player heard, even in part, becomes history; a skipped line was
     * never said. A repeated report changes nothing.
     */
    public static function spoken(int $id, string $sessionId, string $status, ?int $gameTime): void {
        if (!MessageDAO::wasDelivered($id, $sessionId)) {
            throw new ApiError(404, 'unknown_message', 'This line was never delivered to this session.');
        }
        $line = Database::transaction(function () use ($id, $sessionId, $status, $gameTime): ?array {
            $line = MessageDAO::markSpoken($id, $sessionId, $status);
            if ($line !== null && $status !== 'skipped' && $line['text'] !== '') {
                HistoryDAO::add($sessionId, $line['npc_id'], $line['player_name'], 'npc', $line['npc_name'], $line['text'], $gameTime, $id);
            }

            return $line;
        });
        if ($line !== null && $status === 'finished' && $line['text'] !== '') {
            PluginManager::queueHeard(['npc' => $line['npc_name'], 'player' => $line['player_name'], 'text' => $line['text']]);
        }
    }
}
