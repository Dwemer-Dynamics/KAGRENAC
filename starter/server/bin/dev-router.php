<?php

/**
 * Lets PHP's own web server stand in for Apache while developing: php -S 127.0.0.1:8080 -t . bin/dev-router.php
 *
 * It opens the same folders dwemer-mod.json makes public and nothing else. It has no WebSocket, so a client falls back
 * to asking for waiting lines.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if ($path === '/') {
    header('Location: /ui/public/');
    exit;
}
$file = realpath($root . $path);
if ($path === '/api/health.php') {
    $script = '/api/health.php';
} elseif (str_starts_with($path, '/api/')) {
    $script = '/api/index.php';
} elseif (str_starts_with($path, '/ui/assets/') && $file !== false && str_starts_with($file, "{$root}/ui/assets/") && is_file($file)) {
    // The built-in server sends the file itself.
    return false;
} elseif (str_starts_with($path, '/ui/public')) {
    $script = '/ui/public/index.php';
} else {
    http_response_code(403);
    exit('Forbidden');
}
$_SERVER['SCRIPT_NAME'] = $script;
require $root . $script;
