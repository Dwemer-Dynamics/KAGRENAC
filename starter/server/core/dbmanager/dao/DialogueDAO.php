<?php

/**
 * Stores sessions, conversations and dialogue requests: which request is current, and who may still speak.
 *
 * Each conversation (one session, one NPC) has a generation. A new request or a cancel raises it, and lines of an older
 * generation can never be published. A loaded save starts a new session, and the game cancels the old one.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager\Dao;

final class DialogueDAO extends AbstractDAO {
    /** Remembers a session. Returns true the first time, which means the player has just loaded the game. */
    public static function beginSession(string $sessionId, string $playerName): bool {
        return self::sql()->executeStatement(
            'INSERT INTO sessions (session_id, player_name) VALUES (?, ?) ON CONFLICT DO NOTHING',
            [$sessionId, $playerName]
        ) === 1;
    }

    /** Raises the conversation's generation, which locks it until the transaction ends, and returns the new one. */
    public static function nextGeneration(string $sessionId, int $npcId): int {
        return (int) self::sql()->fetchOne(
            'INSERT INTO conversations (session_id, npc_id) VALUES (?, ?)
             ON CONFLICT (session_id, npc_id) DO UPDATE SET generation = conversations.generation + 1
             RETURNING generation',
            [$sessionId, $npcId]
        );
    }

    /** Stores a request. Returns false when its id was used before. */
    public static function add(string $requestId, string $sessionId, int $npcId, string $chainId, int $generation, string $inputMode): bool {
        return self::sql()->executeStatement(
            'INSERT INTO dialogue_requests (request_id, session_id, npc_id, chain_id, generation, input_mode)
             VALUES (?, ?, ?, ?, ?, ?) ON CONFLICT DO NOTHING',
            [$requestId, $sessionId, $npcId, $chainId, $generation, $inputMode]
        ) === 1;
    }

    /** Tells whether the request may still speak. */
    public static function isCurrent(string $requestId): bool {
        return (bool) self::sql()->fetchOne(
            "SELECT EXISTS (SELECT 1 FROM dialogue_requests r JOIN conversations c USING (session_id, npc_id)
             WHERE r.request_id = ? AND r.generation = c.generation AND r.status = 'accepted')",
            [$requestId]
        );
    }

    /** Marks a request as finished, unless it was cancelled meanwhile. */
    public static function finish(string $requestId, ?string $errorCode): void {
        self::sql()->executeStatement(
            "UPDATE dialogue_requests SET status = ?, error_code = ?, finished_at = now()
             WHERE request_id = ? AND status = 'accepted'",
            [$errorCode === null ? 'done' : 'failed', $errorCode, $requestId]
        );
    }

    /**
     * Returns requests that are still open although no reply takes this long.
     *
     * @return array<string, int> The position of the next line, by request id.
     */
    public static function lost(): array {
        return self::sql()->fetchAllKeyValue(
            "SELECT r.request_id, (SELECT count(*) FROM messages m WHERE m.request_id = r.request_id)
             FROM dialogue_requests r WHERE r.status = 'accepted' AND r.created_at < now() - make_interval(mins => 5)"
        );
    }

    /**
     * Cancels the matching requests of a session and their undelivered lines. A null filter matches everything.
     *
     * @return int How many requests were cancelled before they were finished.
     */
    public static function cancel(string $sessionId, ?int $npcId, ?string $requestId, ?string $chainId): int {
        $filter = 'r.session_id = :session AND (r.npc_id = :npc::int OR :npc::int IS NULL)
            AND (r.request_id = :request::text OR :request::text IS NULL)
            AND (r.chain_id = :chain::text OR :chain::text IS NULL)';
        $values = ['session' => $sessionId, 'npc' => $npcId, 'request' => $requestId, 'chain' => $chainId];

        return self::sql()->transactional(function () use ($filter, $values): int {
            // Raising the generation first locks the conversations, so no line slips in between.
            self::sql()->executeStatement(
                "UPDATE conversations c SET generation = c.generation + 1 WHERE EXISTS (SELECT 1 FROM dialogue_requests r
                 WHERE r.session_id = c.session_id AND r.npc_id = c.npc_id AND r.generation = c.generation AND {$filter})",
                $values
            );
            self::sql()->executeStatement(
                "UPDATE messages m SET status = 'cancelled', audio = NULL FROM dialogue_requests r
                 WHERE m.request_id = r.request_id AND m.status = 'ready' AND {$filter}",
                $values
            );

            return (int) self::sql()->executeStatement(
                "UPDATE dialogue_requests r SET status = 'cancelled', finished_at = now()
                 WHERE r.status = 'accepted' AND {$filter}",
                $values
            );
        });
    }

    /**
     * Returns the newest requests for the dashboard, without any dialogue text.
     *
     * @return list<array<string, mixed>>
     */
    public static function recent(int $limit): array {
        return self::sql()->fetchAllAssociative(
            "SELECT r.request_id, n.name AS npc, r.input_mode, r.status, r.error_code, r.created_at,
                (extract(epoch FROM r.finished_at - r.created_at) * 1000)::int AS duration_ms,
                (SELECT count(*) FROM messages m WHERE m.request_id = r.request_id AND m.error_code IS NULL AND m.text <> ''
                    AND m.spoken_status IN ('started', 'finished', 'interrupted')) AS heard
             FROM dialogue_requests r JOIN npcs n ON n.id = r.npc_id ORDER BY r.created_at DESC LIMIT " . $limit
        );
    }

    /** Deletes finished sessions with their requests and messages. History and memories stay. */
    public static function deleteSessionsOlderThan(int $days): int {
        return (int) self::sql()->executeStatement(
            "DELETE FROM sessions s WHERE s.started_at < now() - make_interval(days => ?)
             AND NOT EXISTS (SELECT 1 FROM dialogue_requests r WHERE r.session_id = s.session_id
                AND r.created_at >= now() - make_interval(days => ?))",
            [$days, $days]
        );
    }
}
