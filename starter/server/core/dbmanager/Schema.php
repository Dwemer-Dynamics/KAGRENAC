<?php

/**
 * Applies the numbered migrations and tells whether the database matches this code.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager;

use Doctrine\DBAL\Connection;
use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\Configuration\Migration\ConfigurationArray;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Metadata\Storage\TableMetadataStorageConfiguration;
use Doctrine\Migrations\MigratorConfiguration;

final class Schema {
    private const TABLE = 'schema_migrations';

    /**
     * Applies every migration that is still missing and returns how many there were. A failed run changes nothing.
     */
    public static function migrate(): int {
        $connection = Database::boot()->getConnection();
        // Two runs at the same moment (an update and a manual run) wait for each other.
        $connection->executeStatement("SELECT pg_advisory_lock(hashtext('example-mod-migrations'))");
        try {
            $migrations = self::migrations($connection);
            $migrations->getMetadataStorage()->ensureInitialized();
            $latest = $migrations->getVersionAliasResolver()->resolveVersionAlias('latest');
            $plan = $migrations->getMigrationPlanCalculator()->getPlanUntilVersion($latest);
            if (count($plan) > 0) {
                $migrations->getMigrator()->migrate($plan, (new MigratorConfiguration())->setAllOrNothing(true));
            }

            return count($plan);
        } finally {
            $connection->executeStatement("SELECT pg_advisory_unlock(hashtext('example-mod-migrations'))");
        }
    }

    /**
     * Returns how many migrations the database has and how many this code has. Cheap enough for the health check: it
     * counts files and rows and never changes the database.
     *
     * @return array{applied: int, expected: int}
     */
    public static function versions(): array {
        $connection = Database::boot()->getConnection();
        $exists = $connection->fetchOne('SELECT to_regclass(?) IS NOT NULL', [self::TABLE]);

        return [
            'applied' => $exists ? (int) $connection->fetchOne('SELECT count(*) FROM ' . self::TABLE) : 0,
            'expected' => count((array) glob(__DIR__ . '/migrations/Version*.php')),
        ];
    }

    /** Builds Doctrine's migration tools for this connection. */
    private static function migrations(Connection $connection): DependencyFactory {
        $configuration = new ConfigurationArray([
            'migrations_paths' => ['Mod\Migrations' => __DIR__ . '/migrations'],
            'all_or_nothing' => true,
            'transactional' => true,
            'check_database_platform' => true,
        ]);
        $factory = DependencyFactory::fromConnection($configuration, new ExistingConnection($connection));
        $table = new TableMetadataStorageConfiguration();
        $table->setTableName(self::TABLE);
        $factory->getConfiguration()->setMetadataStorageConfiguration($table);

        return $factory;
    }
}
