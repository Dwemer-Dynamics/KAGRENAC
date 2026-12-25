<?php

/**
 * Reads and writes stored setting values. SettingRegistry knows which settings exist and what they mean.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager\Dao;

final class SettingDAO extends AbstractDAO {
    /**
     * Returns the stored values that can apply to one profile and one NPC, by scope and name.
     *
     * @return array{global: array<string, mixed>, profile: array<string, mixed>, npc: array<string, mixed>}
     */
    public static function forScopes(?int $profileId, ?int $npcId): array {
        $rows = self::sql()->fetchAllAssociative(
            "SELECT scope, name, value FROM settings
             WHERE scope = 'global' OR (scope = 'profile' AND scope_id = ?) OR (scope = 'npc' AND scope_id = ?)",
            [$profileId, $npcId]
        );
        $values = ['global' => [], 'profile' => [], 'npc' => []];
        foreach ($rows as $row) {
            $values[$row['scope']][$row['name']] = json_decode($row['value'], true);
        }

        return $values;
    }

    /** Stores a value for everyone (scope global, id 0), one profile or one NPC. */
    public static function put(string $scope, int $scopeId, string $name, mixed $value): void {
        self::sql()->executeStatement(
            'INSERT INTO settings (scope, scope_id, name, value) VALUES (?, ?, ?, ?)
             ON CONFLICT (scope, scope_id, name) DO UPDATE SET value = EXCLUDED.value',
            [$scope, $scopeId, $name, self::json($value)]
        );
    }

    /** Removes a value, so the next wider scope applies again. */
    public static function remove(string $scope, int $scopeId, string $name): void {
        self::sql()->executeStatement('DELETE FROM settings WHERE scope = ? AND scope_id = ? AND name = ?', [$scope, $scopeId, $name]);
    }

    /** Tells whether any scope uses this value for the setting. */
    public static function isUsed(string $name, mixed $value): bool {
        return (bool) self::sql()->fetchOne('SELECT EXISTS (SELECT 1 FROM settings WHERE name = ? AND value = ?::jsonb)', [$name, self::json($value)]);
    }
}
