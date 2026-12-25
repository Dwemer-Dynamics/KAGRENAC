<?php

/**
 * Writes short log lines to PHP's error log: Apache's log for requests, the process log for bin/ scripts.
 *
 * Every line starts with [example-mod] [LEVEL] [Area], so it can be filtered. Never pass tokens, API keys, prompts,
 * dialogue text or provider replies.
 */
declare(strict_types=1);

namespace Mod\Lib;

use Throwable;

final class Logger {
    private const LEVELS = ['debug' => 0, 'info' => 1, 'warning' => 2, 'error' => 3];

    /** Writes detail that only helps while developing. */
    public static function debug(string $area, string $message, array $context = []): void {
        self::write('debug', $area, $message, $context);
    }

    /** Writes a normal, expected event. */
    public static function info(string $area, string $message, array $context = []): void {
        self::write('info', $area, $message, $context);
    }

    /** Writes a problem the server worked around. */
    public static function warning(string $area, string $message, array $context = []): void {
        self::write('warning', $area, $message, $context);
    }

    /** Writes a problem that stopped something the player or the dashboard asked for. */
    public static function error(string $area, string $message, array $context = []): void {
        self::write('error', $area, $message, $context);
    }

    /**
     * Writes an exception as its class, message and place. Use it where work continues after the failure.
     */
    public static function exception(string $area, string $message, Throwable $error, string $level = 'error'): void {
        self::write($level, $area, $message, [
            'error' => $error::class,
            'detail' => mb_substr($error->getMessage(), 0, 300),
            'at' => basename($error->getFile()) . ':' . $error->getLine(),
        ]);
    }

    /**
     * Writes one line when its level is on. Line breaks are removed, so a value can never fake another line.
     */
    private static function write(string $level, string $area, string $message, array $context): void {
        try {
            $minimum = (string) AppConfig::get('log_level');
        } catch (Throwable) {
            $minimum = 'info';
        }
        if (self::LEVELS[$level] < (self::LEVELS[$minimum] ?? 1)) {
            return;
        }
        $flags = JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR;
        error_log(sprintf(
            '[example-mod] [%s] [%s] %s%s',
            strtoupper($level),
            $area,
            (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $message),
            $context === [] ? '' : ' ' . json_encode($context, $flags)
        ));
    }
}
