<?php

/**
 * What every DAO shares: the EntityManager and the plain database connection.
 *
 * Tables that pages edit as objects use entities. Tables that many processes write at once (messages, conversations,
 * history) use single SQL statements, so the database itself decides who wins.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager\Dao;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;

abstract class AbstractDAO {
    private static ?EntityManagerInterface $entityManager = null;

    /** Connects every DAO. Called by Database::boot() only. */
    final public static function configure(EntityManagerInterface $entityManager): void {
        self::$entityManager = $entityManager;
    }

    /** Returns the EntityManager. */
    final protected static function entities(): EntityManagerInterface {
        return self::$entityManager ?? throw new LogicException('Call Database::boot() first.');
    }

    /** Returns the connection for SQL. */
    final protected static function sql(): Connection {
        return self::entities()->getConnection();
    }

    /** Encodes a value for a JSONB column. */
    final protected static function json(mixed $value): string {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /** Reads a BYTEA column, which PostgreSQL's driver returns as a stream. */
    final protected static function bytes(mixed $value): ?string {
        return is_resource($value) ? (string) stream_get_contents($value) : $value;
    }
}
