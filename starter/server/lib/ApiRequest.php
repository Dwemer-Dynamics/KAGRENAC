<?php

/**
 * The request an endpoint answers: its body, its query and who sent it. Endpoints read input only through this class.
 */
declare(strict_types=1);

namespace Mod\Lib;

final class ApiRequest {
    public const PROTOCOL = 2;
    private const MAX_JSON_BYTES = 65536;

    /**
     * @param array<string, string> $path Values taken from the address, such as the message id.
     */
    public function __construct(private readonly array $path) {
    }

    /** Returns a value taken from the address. */
    public function path(string $name): string {
        return $this->path[$name];
    }

    /** Returns the query string as checked fields. */
    public function query(): Fields {
        return new Fields($_GET, 'query ');
    }

    /** Refuses the request unless it carries the game's token. */
    public function requireGame(): void {
        // Apache does not pass this header in $_SERVER.
        $header = (string) (array_change_key_case(getallheaders())['authorization'] ?? '');
        $given = str_starts_with($header, 'Bearer ') ? substr($header, 7) : '';
        if (!hash_equals((string) AppConfig::get('token'), $given)) {
            throw new ApiError(401, 'unauthorized', 'Missing or wrong token.');
        }
    }

    /**
     * Refuses the request unless a dashboard page of this server sent it, from any computer.
     */
    public function requireDashboard(): void {
        if (!SameOriginRequest::check($_SERVER)) {
            throw new ApiError(403, 'forbidden', 'This request must come from the dashboard.');
        }
    }

    /**
     * Reads a game message: the token, the protocol version and the expected type.
     */
    public function gameMessage(string $type): Fields {
        $this->requireGame();
        $body = $this->json();
        if (($body['protocol'] ?? null) !== self::PROTOCOL) {
            throw new ApiError(400, 'unsupported_protocol', 'protocol must be ' . self::PROTOCOL . '.');
        }
        if (($body['type'] ?? null) !== $type) {
            throw ApiError::badRequest("type must be {$type}.");
        }

        return new Fields($body);
    }

    /** Reads a dashboard form. */
    public function dashboardForm(): Fields {
        $this->requireDashboard();

        return new Fields($this->json());
    }

    /**
     * Returns the raw body, refusing more than the given size before it is held in memory.
     */
    public function body(int $maximumBytes): string {
        $body = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $maximumBytes
            ? false
            : file_get_contents('php://input', false, null, 0, $maximumBytes + 1);
        if ($body === false || strlen($body) > $maximumBytes) {
            throw new ApiError(413, 'too_large', 'The request body is too large.');
        }

        return $body;
    }

    /**
     * Decodes the body as one JSON object.
     *
     * @return array<string, mixed>
     */
    private function json(): array {
        $body = json_decode($this->body(self::MAX_JSON_BYTES), true, 16);
        if (!is_array($body) || ($body !== [] && array_is_list($body))) {
            throw new ApiError(400, 'bad_json', 'The body must be a JSON object.');
        }

        return $body;
    }
}
