<?php

/**
 * Runs one background job once: php bin/worker.php <name>. The supervisor starts this file; you can also run it by hand.
 *
 * Exit code: 0 done or nothing to do, 10 more work is waiting, 1 failed.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Database;
use Mod\Workers\AbstractWorker;

require __DIR__ . '/bootstrap.php';

$class = AbstractWorker::ALL[$argv[1] ?? ''] ?? null;
if ($class === null) {
    fwrite(STDERR, 'Usage: php bin/worker.php ' . implode('|', array_keys(AbstractWorker::ALL)) . "\n");
    exit(1);
}
Database::boot();
$status = (new $class())->run();
echo "{$argv[1]}: {$status}\n";
exit(match ($status) {
    AbstractWorker::MORE => 10,
    AbstractWorker::FAILED => 1,
    default => 0,
});
