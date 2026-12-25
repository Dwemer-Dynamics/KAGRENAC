<?php

/**
 * Stores the lines waiting for the game. This table decides what is delivered; the doorbell only says "look here".
 */
declare(strict_types=1);

namespace Mod\Core\DbManager\Dao;

use Doctrine\DBAL\ParameterType;

final class MessageDAO extends AbstractDAO {
    // A line nobody fetched in this time is no longer worth speaking.
    private const LIFETIME_MINUTES = 5;

    /**
     * Publishes one line if its request is still current, and returns its id, or null when it came too late.
     *
     * Reading the conversation with FOR SHARE makes a newer request or a cancel wait until this line is stored, so it
     * is either cancelled with the others or never published.
     */
    public static function publish(
        string $requestId,
        int $index,
        ?int $count,
        string $text,
        ?string $audio,
        array $actions,
        ?string $errorCode
    ): ?int {
        $id = self::sql()->fetchOne(
            "WITH current_request AS (
                SELECT r.request_id FROM dialogue_requests r JOIN conversations c USING (session_id, npc_id)
                WHERE r.request_id = ? AND r.generation = c.generation AND r.status = 'accepted' FOR SHARE OF c)
             INSERT INTO messages (request_id, segment_index, segment_count, text, audio, actions, error_code)
             SELECT request_id, ?::int, ?::int, ?, ?::bytea, ?::jsonb, ? FROM current_request RETURNING id",
            [$requestId, $index, $count, $text, $audio, self::json($actions), $errorCode],
            [4 => $audio === null ? ParameterType::NULL : ParameterType::LARGE_OBJECT]
        );

        return $id === false ? null : (int) $id;
    }

    /**
     * Hands a waiting line to the game, once. Returns null when it is unknown, was delivered, cancelled or is too old.
     *
     * @return array<string, mixed>|null
     */
    public static function deliver(int $id, string $sessionId): ?array {
        $row = self::sql()->fetchAssociative(
            "UPDATE messages m SET status = 'delivered' FROM dialogue_requests r, npcs n
             WHERE m.id = ? AND m.status = 'ready' AND r.request_id = m.request_id AND r.session_id = ?
                AND n.id = r.npc_id AND m.created_at > now() - make_interval(mins => " . self::LIFETIME_MINUTES . ")
             RETURNING m.id, m.request_id, r.session_id, r.chain_id, n.game_key, m.segment_index, m.segment_count,
                m.text, m.audio IS NOT NULL AS has_audio, m.actions, m.error_code",
            [$id, $sessionId]
        );
        if ($row === false) {
            return null;
        }

        return ['actions' => json_decode($row['actions'], true)] + $row;
    }

    /**
     * Returns the ids of the lines waiting for a session, oldest first, for a game whose doorbell is down.
     *
     * @return list<array{message_id: int, request_id: string}>
     */
    public static function waiting(string $sessionId): array {
        return self::sql()->fetchAllAssociative(
            "SELECT m.id AS message_id, m.request_id FROM messages m JOIN dialogue_requests r USING (request_id)
             WHERE r.session_id = ? AND m.status = 'ready'
                AND m.created_at > now() - make_interval(mins => " . self::LIFETIME_MINUTES . ')
             ORDER BY m.id LIMIT 20',
            [$sessionId]
        );
    }

    /** Returns the voice of a delivered line, or null. */
    public static function audio(int $id, string $sessionId): ?string {
        $audio = self::sql()->fetchOne(
            "SELECT m.audio FROM messages m JOIN dialogue_requests r USING (request_id)
             WHERE m.id = ? AND r.session_id = ? AND m.status = 'delivered'",
            [$id, $sessionId]
        );

        return $audio === false ? null : self::bytes($audio);
    }

    /**
     * Stores what happened to a delivered line. Returns what the history needs, or null when nothing changed: the line
     * already has its final status, or was never delivered to this session.
     *
     * @return array{npc_id: int, npc_name: string, player_name: string, text: string}|null
     */
    public static function markSpoken(int $id, string $sessionId, string $status): ?array {
        $row = self::sql()->fetchAssociative(
            "UPDATE messages m SET spoken_status = ? FROM dialogue_requests r, sessions s, npcs n
             WHERE m.id = ? AND m.status = 'delivered' AND (m.spoken_status IS NULL OR m.spoken_status = 'started')
                AND r.request_id = m.request_id AND r.session_id = ?
                AND s.session_id = r.session_id AND n.id = r.npc_id
             RETURNING n.id AS npc_id, n.name AS npc_name, s.player_name, m.text",
            [$status, $id, $sessionId]
        );

        return $row === false ? null : $row;
    }

    /** Tells whether a line was delivered to a session. */
    public static function wasDelivered(int $id, string $sessionId): bool {
        return (bool) self::sql()->fetchOne(
            "SELECT EXISTS (SELECT 1 FROM messages m JOIN dialogue_requests r USING (request_id)
             WHERE m.id = ? AND r.session_id = ? AND m.status = 'delivered')",
            [$id, $sessionId]
        );
    }

    /** Expires lines nobody fetched and drops voices that were played long ago. Returns how many rows changed. */
    public static function expire(): int {
        return (int) self::sql()->executeStatement(
            "UPDATE messages SET status = CASE WHEN status = 'ready' THEN 'expired' ELSE status END, audio = NULL
             WHERE created_at < now() - make_interval(mins => 2 * " . self::LIFETIME_MINUTES . ")
                AND (status = 'ready' OR audio IS NOT NULL)"
        );
    }
}
