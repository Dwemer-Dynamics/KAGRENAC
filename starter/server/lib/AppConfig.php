<?php

/**
 * Reads the private settings file once per process.
 */
declare(strict_types=1);

namespace Mod\Lib;

use RuntimeException;

final class AppConfig {
    private const PATH = __DIR__ . '/../config/config.inc.php';

    /** @var array<string, mixed>|null The settings, once read. */
    private static ?array $values = null;

    /**
     * Returns one setting. Fails when the file is missing or still holds the template's token, so an unfinished
     * install never answers the game.
     */
    public static function get(string $name): mixed {
        self::$values ??= self::read();

        return self::$values[$name] ?? throw new RuntimeException("config.inc.php has no \"{$name}\".");
    }

    /**
     * Returns the port of the doorbell process on this computer: the distro's choice first, then the settings file.
     */
    public static function doorbellPort(): int {
        $port = (string) ($_SERVER['DWEMER_MOD_WS_PORT'] ?? getenv('DWEMER_MOD_WS_PORT'));

        return (int) ($port !== '' ? $port : self::get('doorbell_port'));
    }

    /**
     * Returns the key this server's own processes use between themselves. It is derived from the game's token, so the
     * token itself never opens the doorbell's internal routes.
     */
    public static function internalKey(): string {
        return hash_hmac('sha256', 'doorbell-internal', (string) self::get('token'));
    }

    /**
     * Loads and checks the file.
     *
     * @return array<string, mixed>
     */
    private static function read(): array {
        $values = is_file(self::PATH) ? require self::PATH : null;
        if (!is_array($values)) {
            throw new RuntimeException('config/config.inc.php is missing. Copy config.inc.tmpl.php and fill it in.');
        }
        $token = $values['token'] ?? null;
        if (!is_string($token) || strlen($token) < 16 || str_contains($token, 'CHANGE_ME')) {
            throw new RuntimeException('config/config.inc.php needs a real token of at least 16 characters.');
        }

        return $values;
    }
}
