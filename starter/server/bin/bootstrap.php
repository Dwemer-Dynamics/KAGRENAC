<?php

/**
 * Shared start of every bin/ script: refuses to run from a browser and loads the classes.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!is_file(__DIR__ . '/../vendor/autoload.php')) {
    fwrite(STDERR, "vendor/ is missing. Run: composer install --no-dev\n");
    exit(1);
}
require __DIR__ . '/../vendor/autoload.php';
