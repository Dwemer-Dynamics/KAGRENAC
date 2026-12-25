<?php

/**
 * Brings the database up to date. Safe to run again: it only applies what is missing.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Schema;

require __DIR__ . '/bootstrap.php';

try {
    $applied = Schema::migrate();
    echo $applied === 0 ? "The database is up to date.\n" : "Applied {$applied} migration(s).\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Migration failed: {$error->getMessage()}\n");
    exit(1);
}
