<?php

/**
 * Reads and writes the saved connectors and the record of their calls.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager\Dao;

use Doctrine\DBAL\ParameterType;
use Mod\Core\Entities\System\Connector;

final class ConnectorDAO extends AbstractDAO {
    /**
     * Returns every connector of one kind in the order it was added.
     *
     * @return list<Connector>
     */
    public static function ofKind(string $kind): array {
        return self::entities()->getRepository(Connector::class)->findBy(['kind' => $kind], ['id' => 'ASC']);
    }

    /** Returns one connector, or null. */
    public static function find(int $id): ?Connector {
        return self::entities()->find(Connector::class, $id);
    }

    /** Stores a new or changed connector. */
    public static function save(Connector $connector): void {
        self::entities()->persist($connector);
        self::entities()->flush();
    }

    /** Deletes a connector. The caller checks that no setting uses it. */
    public static function delete(Connector $connector): void {
        self::entities()->remove($connector);
        self::entities()->flush();
    }

    /** Records one call to a service: how it went and how long it took, never what was sent or answered. */
    public static function recordCall(string $kind, string $name, ?string $requestId, bool $ok, int $durationMs, string $detail): void {
        self::sql()->executeStatement(
            'INSERT INTO connector_calls (kind, connector_name, request_id, ok, duration_ms, detail) VALUES (?, ?, ?, ?, ?, ?)',
            [$kind, $name, $requestId, $ok, $durationMs, $detail],
            [3 => ParameterType::BOOLEAN]
        );
    }

    /**
     * Returns the newest calls.
     *
     * @return list<array<string, mixed>>
     */
    public static function recentCalls(int $limit): array {
        return self::sql()->fetchAllAssociative(
            'SELECT kind, connector_name, request_id, ok, duration_ms, detail, created_at
             FROM connector_calls ORDER BY id DESC LIMIT ?',
            [$limit],
            [ParameterType::INTEGER]
        );
    }
}
