<?php

/**
 * Tells the launcher and the game whether this server can answer. Needs no token and shows no private value.
 *
 * It does not depend on the doorbell: the game still gets every line without it, only later.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Schema;
use Mod\Lib\ApiError;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\AppConfig;
use Mod\Lib\Logger;
use Mod\Managers\GameRpc\GameRpcManager;

if (!is_file(__DIR__ . '/../vendor/autoload.php')) {
    http_response_code(503);
    header('Content-Type: application/json');
    exit('{"protocol":2,"ok":false,"error":{"code":"not_installed","message":"Run composer install first."}}');
}
require __DIR__ . '/../vendor/autoload.php';

try {
    AppConfig::get('token');
    $schema = Schema::versions();
    if ($schema['applied'] !== $schema['expected']) {
        throw new ApiError(503, 'not_migrated', 'Run bin/migrate.php first.');
    }
    ApiReply::send([
        'service' => 'example-mod-server',
        'server_version' => trim((string) file_get_contents(__DIR__ . '/../VERSION')),
        'protocols' => [ApiRequest::PROTOCOL],
        'schema' => $schema['applied'],
        'capabilities' => ['dialogue', 'doorbell', 'game_rpc', 'events', 'speech_input'],
        'rpc_methods' => GameRpcManager::METHODS,
    ]);
} catch (ApiError $error) {
    ApiReply::error($error);
} catch (Throwable $error) {
    Logger::exception('Health', 'Not ready', $error);
    ApiReply::error(new ApiError(503, 'not_ready', 'The settings file or the database is not ready. The server log has the details.'));
}
