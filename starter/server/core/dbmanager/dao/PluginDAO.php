<?php

/**
 * Stores which plugins are on, what they saved, and events waiting to be handed to them.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager\Dao;

use Doctrine\DBAL\ParameterType;

final class PluginDAO extends AbstractDAO {
    /**
     * Returns the stored state of every plugin that was ever turned on, by plugin id.
     *
     * @return array<string, array{enabled: bool, failures: int, disabled_reason: string}>
     */
    public static function states(): array {
        return self::sql()->fetchAllAssociativeIndexed('SELECT plugin_id, enabled, failures, disabled_reason FROM plugins');
    }

    /** Turns a plugin on or off, forgets its earlier failures, and drops queued events when turned off. */
    public static function setEnabled(string $pluginId, bool $enabled, string $reason = ''): void {
        self::sql()->executeStatement(
            'INSERT INTO plugins (plugin_id, enabled, disabled_reason) VALUES (?, ?, ?) ON CONFLICT (plugin_id) DO UPDATE
             SET enabled = EXCLUDED.enabled, failures = 0, disabled_reason = EXCLUDED.disabled_reason',
            [$pluginId, $enabled, $reason],
            [1 => ParameterType::BOOLEAN]
        );
        if (!$enabled) {
            self::sql()->executeStatement('DELETE FROM plugin_events WHERE plugin_id = ?', [$pluginId]);
        }
    }

    /** Counts failures in a row and returns the count; a success sets it back to zero. */
    public static function recordResult(string $pluginId, bool $ok): int {
        return (int) self::sql()->fetchOne(
            'UPDATE plugins SET failures = CASE WHEN ? THEN 0 ELSE failures + 1 END WHERE plugin_id = ? RETURNING failures',
            [$ok, $pluginId],
            [ParameterType::BOOLEAN]
        );
    }

    /** Returns a value the plugin saved, or null. */
    public static function read(string $pluginId, string $name): mixed {
        $value = self::sql()->fetchOne('SELECT value FROM plugin_data WHERE plugin_id = ? AND name = ?', [$pluginId, $name]);

        return $value === false ? null : json_decode($value, true);
    }

    /** Saves a value for the plugin. */
    public static function write(string $pluginId, string $name, mixed $value): void {
        self::sql()->executeStatement(
            'INSERT INTO plugin_data (plugin_id, name, value) VALUES (?, ?, ?)
             ON CONFLICT (plugin_id, name) DO UPDATE SET value = EXCLUDED.value',
            [$pluginId, $name, self::json($value)]
        );
    }

    /** Stores an event for the plugin worker. */
    public static function queueEvent(string $pluginId, string $hook, array $payload): void {
        self::sql()->executeStatement(
            'INSERT INTO plugin_events (plugin_id, hook, payload) VALUES (?, ?, ?)',
            [$pluginId, $hook, self::json($payload)]
        );
    }

    /**
     * Takes the oldest waiting event of a plugin that is on, counting the attempt, or returns null.
     *
     * @return array{id: int, plugin_id: string, hook: string, payload: array<string, mixed>, attempts: int}|null
     */
    public static function takeEvent(): ?array {
        $row = self::sql()->fetchAssociative(
            'UPDATE plugin_events SET attempts = attempts + 1 WHERE id = (SELECT e.id FROM plugin_events e
                JOIN plugins p USING (plugin_id) WHERE p.enabled ORDER BY e.id LIMIT 1 FOR UPDATE OF e SKIP LOCKED)
             RETURNING id, plugin_id, hook, payload, attempts'
        );

        return $row === false ? null : ['payload' => json_decode($row['payload'], true)] + $row;
    }

    /** Removes an event that was handled or given up. */
    public static function deleteEvent(int $id): void {
        self::sql()->executeStatement('DELETE FROM plugin_events WHERE id = ?', [$id]);
    }
}
