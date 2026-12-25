<?php

/**
 * A refusal or failure with the HTTP status, short code and message the caller may see.
 */
declare(strict_types=1);

namespace Mod\Lib;

use RuntimeException;

final class ApiError extends RuntimeException {
    /**
     * @param int $status HTTP status.
     * @param string $errorCode Stable code from docs/protocol.md, such as bad_request.
     * @param string $message Plain sentence without private details.
     */
    public function __construct(public readonly int $status, public readonly string $errorCode, string $message) {
        parent::__construct($message);
    }

    /** Returns a refusal for a request that is not valid. */
    public static function badRequest(string $message): self {
        return new self(400, 'bad_request', $message);
    }

    /** Returns a refusal for something that does not exist. */
    public static function notFound(string $message): self {
        return new self(404, 'not_found', $message);
    }
}
