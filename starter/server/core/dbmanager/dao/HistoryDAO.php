<?php

/**
 * Stores what NPCs remember: lines the player said or heard, game events, and summaries of older lines.
 *
 * Rows belong to one player character. When an older save is loaded, everything later than it is marked rolled back
 * and is never shown to a model again.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager\Dao;

use Doctrine\DBAL\ParameterType;

final class HistoryDAO extends AbstractDAO {
    /**
     * Adds a line or an event and returns its id. An event without an NPC is known to everyone. A delivered line that
     * is already there is not added again; the id is 0 then.
     *
     * @param string $speaker player, npc or event.
     */
    public static function add(
        string $sessionId,
        ?int $npcId,
        string $playerName,
        string $speaker,
        string $speakerName,
        string $text,
        ?int $gameTime,
        ?int $messageId = null
    ): int {
        return (int) self::sql()->fetchOne(
            'INSERT INTO history (session_id, npc_id, player_name, speaker, speaker_name, text, game_time, message_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT (message_id) DO NOTHING RETURNING id',
            [$sessionId, $npcId, $playerName, $speaker, $speakerName, $text, $gameTime, $messageId]
        );
    }

    /** Marks everything later than the loaded save as never having happened. */
    public static function rollBack(string $playerName, int $gameTime): void {
        foreach (['history', 'memories'] as $table) {
            self::sql()->executeStatement(
                "UPDATE {$table} SET rolled_back = TRUE WHERE player_name = ? AND game_time > ? AND NOT rolled_back",
                [$playerName, $gameTime]
            );
        }
    }

    /**
     * Returns the newest lines and events this NPC knows, oldest first, without the one that has the given id.
     *
     * @return list<array{id: int, speaker: string, speaker_name: string, text: string}>
     */
    public static function recent(int $npcId, string $playerName, int $limit, int $exceptId): array {
        return array_reverse(self::sql()->fetchAllAssociative(
            'SELECT id, speaker, speaker_name, text FROM history
             WHERE player_name = ? AND (npc_id = ? OR npc_id IS NULL) AND id <> ? AND NOT rolled_back ORDER BY id DESC LIMIT ?',
            [$playerName, $npcId, $exceptId, $limit],
            [3 => ParameterType::INTEGER]
        ));
    }

    /**
     * Returns the newest rows for the Conversations page, of one NPC or of everyone.
     *
     * @return list<array<string, mixed>>
     */
    public static function page(?int $npcId, int $limit): array {
        return self::sql()->fetchAllAssociative(
            'SELECT h.id, n.name AS npc, h.player_name, h.speaker, h.speaker_name, h.text, h.rolled_back, h.created_at
             FROM history h LEFT JOIN npcs n ON n.id = h.npc_id
             WHERE h.npc_id = ?::int OR ?::int IS NULL ORDER BY h.id DESC LIMIT ?',
            [$npcId, $npcId, $limit],
            [2 => ParameterType::INTEGER]
        );
    }

    /** Forgets one row, or nothing when it is already gone. */
    public static function delete(int $id): void {
        self::sql()->executeStatement('DELETE FROM history WHERE id = ?', [$id]);
    }

    /** Forgets everything one NPC remembers. */
    public static function deleteForNpc(int $npcId): void {
        self::sql()->executeStatement('DELETE FROM history WHERE npc_id = ?', [$npcId]);
        self::sql()->executeStatement('DELETE FROM memories WHERE npc_id = ?', [$npcId]);
    }

    /**
     * Returns the newest summaries, oldest first. An empty one marks lines the model had nothing to say about or failed to summarize.
     *
     * @return list<string>
     */
    public static function memories(int $npcId, string $playerName, int $limit): array {
        return array_reverse(self::sql()->fetchFirstColumn(
            "SELECT text FROM memories WHERE npc_id = ? AND player_name = ? AND text <> '' AND NOT rolled_back ORDER BY id DESC LIMIT ?",
            [$npcId, $playerName, $limit],
            [2 => ParameterType::INTEGER]
        ));
    }

    /**
     * Returns conversations with enough unsummarized lines outside each NPC's own remembered-lines window.
     * Their order is random, so one conversation does not hold up the others.
     *
     * @return list<array{npc_id: int, player_name: string}>
     */
    public static function unsummarized(int $intervalLines, int $defaultHistoryLines, int $limit): array {
        return self::sql()->fetchAllAssociative(
            "SELECT h.npc_id, h.player_name FROM history h
             JOIN npcs n ON n.id = h.npc_id
             LEFT JOIN settings sn ON sn.scope = 'npc' AND sn.scope_id = n.id AND sn.name = 'dialogue.history_lines'
             LEFT JOIN settings sp ON sp.scope = 'profile'
                AND sp.scope_id = COALESCE(n.profile_id, (SELECT id FROM profiles ORDER BY is_default DESC, name ASC LIMIT 1))
                AND sp.name = 'dialogue.history_lines'
             LEFT JOIN settings sg ON sg.scope = 'global' AND sg.scope_id = 0 AND sg.name = 'dialogue.history_lines'
             WHERE h.npc_id IS NOT NULL AND NOT h.rolled_back AND h.id > COALESCE((SELECT max(m.last_history_id)
                FROM memories m WHERE m.npc_id = h.npc_id AND m.player_name = h.player_name AND NOT m.rolled_back), 0)
             GROUP BY h.npc_id, h.player_name, sn.value, sp.value, sg.value
             HAVING count(*) >= ? + COALESCE((sn.value #>> '{}')::int, (sp.value #>> '{}')::int, (sg.value #>> '{}')::int, ?)
             ORDER BY random() LIMIT ?",
            [$intervalLines, $defaultHistoryLines, $limit],
            [ParameterType::INTEGER, ParameterType::INTEGER, ParameterType::INTEGER]
        );
    }

    /**
     * Returns the oldest lines no summary covers yet.
     *
     * @return list<array{id: int, speaker_name: string, text: string, game_time: int|null}>
     */
    public static function nextToSummarize(int $npcId, string $playerName, int $limit): array {
        return self::sql()->fetchAllAssociative(
            'SELECT id, speaker_name, text, game_time FROM history
             WHERE npc_id = ? AND player_name = ? AND NOT rolled_back AND id > COALESCE((SELECT max(last_history_id)
                FROM memories WHERE npc_id = ? AND player_name = ? AND NOT rolled_back), 0)
             ORDER BY id LIMIT ?',
            [$npcId, $playerName, $npcId, $playerName, $limit],
            [4 => ParameterType::INTEGER]
        );
    }

    /**
     * Stores a summary, unless the summarized lines were rolled back or deleted while the model was writing it.
     */
    public static function addMemory(int $npcId, string $playerName, string $text, ?int $gameTime, int $lastHistoryId): bool {
        return self::sql()->executeStatement(
            'INSERT INTO memories (npc_id, player_name, text, game_time, last_history_id)
             SELECT npc_id, player_name, ?, ?::bigint, id FROM history
             WHERE id = ? AND npc_id = ? AND player_name = ? AND NOT rolled_back ON CONFLICT DO NOTHING',
            [$text, $gameTime, $lastHistoryId, $npcId, $playerName]
        ) === 1;
    }
}
