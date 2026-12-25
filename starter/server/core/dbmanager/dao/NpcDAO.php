<?php

/**
 * Reads and writes NPCs and their portraits.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager\Dao;

use Doctrine\DBAL\ParameterType;
use Mod\Core\Entities\System\Npc;

final class NpcDAO extends AbstractDAO {
    /**
     * Returns the NPC the game means, adding it the first time it is met. The name follows the game.
     */
    public static function meet(string $gameKey, string $name): Npc {
        $id = self::sql()->fetchOne(
            'INSERT INTO npcs (game_key, name) VALUES (?, ?)
             ON CONFLICT (game_key) DO UPDATE SET name = EXCLUDED.name, last_seen_at = now() RETURNING id',
            [$gameKey, $name]
        );

        return self::entities()->find(Npc::class, (int) $id);
    }

    /** Returns the id of the NPC the game means, or null when it was never met. */
    public static function idOf(string $gameKey): ?int {
        $id = self::sql()->fetchOne('SELECT id FROM npcs WHERE game_key = ?', [$gameKey]);

        return $id === false ? null : (int) $id;
    }

    /** Returns one NPC, or null. */
    public static function find(int $id): ?Npc {
        return self::entities()->find(Npc::class, $id);
    }

    /**
     * Returns NPCs whose name contains the text, the last seen first, with whether each has a portrait.
     *
     * @return list<array{id: int, name: string, game_key: string, profile: string|null, has_portrait: bool}>
     */
    public static function search(string $text, int $limit): array {
        return self::sql()->fetchAllAssociative(
            "SELECT n.id, n.name, n.game_key, p.name AS profile, i.npc_id IS NOT NULL AS has_portrait
             FROM npcs n LEFT JOIN profiles p ON p.id = n.profile_id LEFT JOIN npc_portraits i ON i.npc_id = n.id
             WHERE strpos(lower(n.name), lower(?)) > 0 OR ? = ''
             ORDER BY n.last_seen_at DESC, n.id LIMIT ?",
            [$text, $text, $limit],
            [2 => ParameterType::INTEGER]
        );
    }

    /** Stores a changed NPC. */
    public static function save(Npc $npc): void {
        self::entities()->persist($npc);
        self::entities()->flush();
    }

    /** Deletes an NPC with its settings and everything it remembers. */
    public static function delete(Npc $npc): void {
        self::sql()->transactional(function () use ($npc): void {
            self::sql()->executeStatement("DELETE FROM settings WHERE scope = 'npc' AND scope_id = ?", [$npc->id()]);
            self::entities()->remove($npc);
            self::entities()->flush();
        });
    }

    /**
     * Returns an NPC's portrait, or null when it has none.
     *
     * @return array{content_type: string, image: string}|null
     */
    public static function portrait(int $npcId): ?array {
        $row = self::sql()->fetchAssociative('SELECT content_type, image FROM npc_portraits WHERE npc_id = ?', [$npcId]);

        return $row === false ? null : ['content_type' => $row['content_type'], 'image' => (string) self::bytes($row['image'])];
    }

    /** Stores an NPC's portrait, replacing the old one. */
    public static function savePortrait(int $npcId, string $contentType, string $image): void {
        self::sql()->executeStatement(
            'INSERT INTO npc_portraits (npc_id, content_type, image) VALUES (?, ?, ?)
             ON CONFLICT (npc_id) DO UPDATE SET content_type = EXCLUDED.content_type, image = EXCLUDED.image',
            [$npcId, $contentType, $image],
            [2 => ParameterType::LARGE_OBJECT]
        );
    }

    /** Removes an NPC's portrait. */
    public static function deletePortrait(int $npcId): void {
        self::sql()->executeStatement('DELETE FROM npc_portraits WHERE npc_id = ?', [$npcId]);
    }
}
