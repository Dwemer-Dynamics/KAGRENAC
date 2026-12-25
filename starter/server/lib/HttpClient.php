<?php

/**
 * Sends one HTTP request with fixed limits. Used by drivers only.
 *
 * Requests are never repeated and redirects are never followed. A failure names the host, never the address, the
 * headers or the reply.
 */
declare(strict_types=1);

namespace Mod\Lib;

use Closure;
use CurlHandle;
use RuntimeException;

final class HttpClient {
    private const CONNECT_SECONDS = 5;
    // A stream may take this long in total, including the work done with each piece.
    private const STREAM_SECONDS = 170;
    private const MAX_REPLY_BYTES = 20971520;

    /**
     * Posts JSON and returns the whole reply.
     *
     * @param array<string, string> $headers
     */
    public static function postJson(string $url, array $body, array $headers, int $timeoutMs): string {
        return self::send($url, self::encode($body), $headers + ['Content-Type' => 'application/json'], $timeoutMs);
    }

    /**
     * Posts a form with one file, as speech services expect, and returns the whole reply.
     *
     * @param array<string, mixed> $fields Form fields; a file is a CURLStringFile.
     * @param array<string, string> $headers
     */
    public static function postForm(string $url, array $fields, array $headers, int $timeoutMs): string {
        return self::send($url, $fields, $headers, $timeoutMs);
    }

    /**
     * Posts JSON and hands over each piece of the reply as it arrives. The callback returns false to stop early.
     *
     * @param int $silenceSeconds The longest time without any data.
     * @param array<string, string> $headers
     * @param Closure(string): bool $onChunk
     */
    public static function streamJson(string $url, array $body, array $headers, int $silenceSeconds, Closure $onChunk): void {
        $headers += ['Content-Type' => 'application/json'];
        self::send($url, self::encode($body), $headers, self::STREAM_SECONDS * 1000, $onChunk, $silenceSeconds);
    }

    /** Encodes a request body. */
    private static function encode(array $body): string {
        return json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Sends the request and checks the status. With a callback, only a successful reply's pieces reach it.
     *
     * @param array<string, string> $headers
     * @param Closure(string): bool|null $onChunk
     */
    private static function send(
        string $url,
        string|array $body,
        array $headers,
        int $timeoutMs,
        ?Closure $onChunk = null,
        int $silenceSeconds = 0
    ): string {
        $host = (string) parse_url($url, PHP_URL_HOST);
        $received = '';
        $size = 0;
        $stopped = false;
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => array_map(fn (string $name) => "{$name}: {$headers[$name]}", array_keys($headers)),
            CURLOPT_PROTOCOLS_STR => 'http,https',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_SECONDS,
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_LOW_SPEED_LIMIT => 1,
            CURLOPT_LOW_SPEED_TIME => $silenceSeconds,
            CURLOPT_WRITEFUNCTION => function (CurlHandle $curl, string $chunk) use (&$received, &$size, &$stopped, $onChunk): int {
                $size += strlen($chunk);
                if ($size > self::MAX_REPLY_BYTES) {
                    return 0;
                }
                if ($onChunk === null) {
                    $received .= $chunk;
                } elseif (curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 200) {
                    $stopped = !$onChunk($chunk);
                }

                // Returning another number tells curl to stop the transfer.
                return $stopped ? 0 : strlen($chunk);
            },
        ]);
        $finished = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($stopped) {
            return '';
        }
        if ($finished === false) {
            throw new RuntimeException("{$host} did not answer (" . curl_strerror(curl_errno($curl)) . ').');
        }
        if ($status < 200 || $status > 299) {
            throw new RuntimeException("{$host} answered HTTP {$status}.");
        }

        return $received;
    }
}
