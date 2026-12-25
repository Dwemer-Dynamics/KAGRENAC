<?php

/**
 * Sets up database access once per process: one Doctrine EntityManager shared by every DAO.
 *
 * Only core/ talks to the database. Managers use entities and DAOs, and Database::transaction() where several writes
 * must succeed together.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager;

use Closure;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use Mod\Core\DbManager\Dao\AbstractDAO;
use Mod\Lib\AppConfig;
use SensitiveParameter;

final class Database {
    private static ?EntityManagerInterface $entityManager = null;

    /**
     * Returns the shared EntityManager, connecting the DAOs to it the first time. The connection itself opens with the
     * first query.
     */
    public static function boot(): EntityManagerInterface {
        if (self::$entityManager !== null) {
            return self::$entityManager;
        }
        $mapping = ORMSetup::createAttributeMetadataConfiguration([__DIR__ . '/../entities'], false);
        $mapping->enableNativeLazyObjects(true);
        $mapping->setMiddlewares([self::sessionMiddleware()]);
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_pgsql',
            'host' => AppConfig::get('host'),
            'port' => AppConfig::get('port'),
            'dbname' => AppConfig::get('database'),
            'user' => AppConfig::get('username'),
            'password' => AppConfig::get('password'),
            'application_name' => 'example-mod',
            'sslmode' => 'disable',
        ], $mapping);
        self::$entityManager = new EntityManager($connection, $mapping);
        AbstractDAO::configure(self::$entityManager);

        return self::$entityManager;
    }

    /**
     * Runs the writes together: all of them are kept, or none. Never call a provider or the game inside.
     *
     * @template T
     * @param Closure(): T $writes
     * @return T
     */
    public static function transaction(Closure $writes): mixed {
        return self::boot()->getConnection()->transactional($writes);
    }

    /** Resolves tables in public and interprets timestamps in UTC on each connection. */
    private static function sessionMiddleware(): Middleware {
        return new class implements Middleware {
            /** Wraps the DBAL driver so every new connection pins search_path and UTC. */
            public function wrap(Driver $driver): Driver {
                return new class ($driver) extends AbstractDriverMiddleware {
                    /** Opens the connection, then sets search_path and UTC. */
                    public function connect(#[SensitiveParameter] array $params): Driver\Connection {
                        $connection = parent::connect($params);
                        $connection->exec('SET search_path TO public');
                        $connection->exec("SET TIME ZONE 'UTC'");

                        return $connection;
                    }
                };
            }
        };
    }
}
