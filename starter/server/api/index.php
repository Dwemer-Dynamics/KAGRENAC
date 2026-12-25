<?php

/**
 * Front door of the API: finds the file that answers an address, runs it, and turns every failure into one plain reply.
 *
 * Each endpoint is one file that returns a function. It checks who asks, reads the fields, calls a manager and replies.
 */
declare(strict_types=1);

use Doctrine\DBAL\Exception\ConnectionException;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Mod\Core\DbManager\Database;
use Mod\Lib\ApiError;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\Logger;

// Method, address below api/, file. docs/protocol.md describes the game's part, api/v1/ui/README.md the dashboard's.
// No folder may have the name of an address: Apache would open the folder, so message/ answers v1/messages.
const ROUTES = [
    ['POST', 'v1/dialogue/request', 'dialogue/request.php'],
    ['POST', 'v1/dialogue/spoken', 'dialogue/spoken.php'],
    ['POST', 'v1/dialogue/cancel', 'dialogue/cancel.php'],
    ['GET', 'v1/messages', 'message/waiting.php'],
    ['GET', 'v1/messages/{id}', 'message/deliver.php'],
    ['GET', 'v1/messages/{id}/audio', 'message/audio.php'],
    ['POST', 'v1/events/record', 'events/record.php'],
    ['POST', 'v1/speech/transcribe', 'speech/transcribe.php'],

    ['POST', 'v1/ui/settings/save', 'ui/settings_save.php'],
    ['POST', 'v1/ui/connectors/save', 'ui/connector_save.php'],
    ['POST', 'v1/ui/connectors/delete', 'ui/connector_delete.php'],
    ['POST', 'v1/ui/connectors/test', 'ui/connector_test.php'],
    ['POST', 'v1/ui/profiles/save', 'ui/profile_save.php'],
    ['POST', 'v1/ui/profiles/delete', 'ui/profile_delete.php'],
    ['POST', 'v1/ui/npcs/save', 'ui/npc_save.php'],
    ['POST', 'v1/ui/npcs/delete', 'ui/npc_delete.php'],
    ['POST', 'v1/ui/npcs/forget', 'ui/npc_forget.php'],
    ['GET', 'v1/ui/npcs/{id}/portrait', 'ui/portrait.php'],
    ['POST', 'v1/ui/npcs/{id}/portrait', 'ui/portrait_save.php'],
    ['POST', 'v1/ui/npcs/{id}/portrait/delete', 'ui/portrait_delete.php'],
    ['POST', 'v1/ui/history/delete', 'ui/history_delete.php'],
    ['POST', 'v1/ui/plugins/save', 'ui/plugin_save.php'],
    ['POST', 'v1/ui/chat', 'ui/chat.php'],
];

require __DIR__ . '/../vendor/autoload.php';

try {
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    $address = trim(substr((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen($base)), '/');
    $allowed = [];
    $file = null;
    foreach (ROUTES as [$method, $pattern, $candidate]) {
        $idPattern = str_starts_with($pattern, 'v1/ui/') ? '(?<id>[1-9][0-9]{0,8})' : '(?<id>[1-9][0-9]{0,17})';
        if (preg_match('~^' . str_replace('{id}', $idPattern, $pattern) . '$~D', $address, $match) !== 1) {
            continue;
        }
        $allowed[] = $method;
        if ($method === $_SERVER['REQUEST_METHOD']) {
            $file = $candidate;
            break;
        }
    }
    if ($file === null) {
        if ($allowed === []) {
            throw ApiError::notFound('There is nothing at this address.');
        }
        header('Allow: ' . implode(', ', $allowed));
        throw new ApiError(405, 'method_not_allowed', 'This address only takes ' . implode(' or ', $allowed) . '.');
    }
    Database::boot();
    (require __DIR__ . "/v1/{$file}")(new ApiRequest(array_filter($match, is_string(...), ARRAY_FILTER_USE_KEY)));
} catch (Throwable $error) {
    if (!$error instanceof ApiError) {
        Logger::exception('Api', "{$_SERVER['REQUEST_METHOD']} failed", $error);
        $error = match (true) {
            $error instanceof ConnectionException => new ApiError(503, 'database_unavailable', 'The database does not answer.'),
            $error instanceof TableNotFoundException => new ApiError(503, 'not_migrated', 'Run bin/migrate.php first.'),
            default => new ApiError(500, 'internal_error', 'Something went wrong. The server log has the details.'),
        };
    }
    // Work done after the reply can no longer answer; it is already in the log.
    if (!headers_sent()) {
        ApiReply::error($error);
    }
}
