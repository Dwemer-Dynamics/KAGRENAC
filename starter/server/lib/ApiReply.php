<?php

/**
 * Sends replies in the one shape every endpoint uses.
 */
declare(strict_types=1);

namespace Mod\Lib;

use Closure;

final class ApiReply {
    /** Sends a successful reply. */
    public static function send(array $data, int $status = 200): void {
        self::write($status, self::encode($data));
    }

    /**
     * Sends a successful reply, lets the caller go, then runs the given work in the same request.
     *
     * Content-Length and "Connection: close" let the client finish reading while PHP continues.
     */
    public static function sendThen(array $data, int $status, Closure $work): void {
        $body = self::encode($data);
        ignore_user_abort(true);
        header('Connection: close');
        header('Content-Length: ' . strlen($body));
        self::write($status, $body);
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
        $work();
    }

    /** Sends a refusal or failure. */
    public static function error(ApiError $error): void {
        self::write($error->status, (string) json_encode([
            'protocol' => ApiRequest::PROTOCOL,
            'ok' => false,
            'error' => ['code' => $error->errorCode, 'message' => $error->getMessage()],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /** Sends a stored file, such as a voice line. */
    public static function file(string $contentType, string $bytes): void {
        header('Content-Length: ' . strlen($bytes));
        self::write(200, $bytes, $contentType);
    }

    /** Adds the protocol fields and encodes the reply. */
    private static function encode(array $data): string {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

        return json_encode(['protocol' => ApiRequest::PROTOCOL, 'ok' => true] + $data, $flags);
    }

    /** Writes the status, the headers and the body. */
    private static function write(int $status, string $body, string $contentType = 'application/json; charset=utf-8'): void {
        http_response_code($status);
        header("Content-Type: {$contentType}");
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo $body;
    }
}
