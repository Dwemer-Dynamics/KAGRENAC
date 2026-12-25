<?php

/**
 * Tells whether a request that changes something was sent by a page of this server, so other web sites cannot send it.
 *
 * It works from any computer that can open the dashboard and never looks at the visitor's address. It is protection
 * against cross-site requests, not a login: any program that can reach the server can send matching headers.
 */
declare(strict_types=1);

namespace Mod\Lib;

final class SameOriginRequest {
    /**
     * Returns whether the request carries the page marker and comes from this server's own origin.
     *
     * A browser never lets another site add X-Mod-Request without asking this server first. Sec-Fetch-Site, when the
     * browser sends it, must say "same-origin", and Origin (or else Referer) must match the address that was opened.
     *
     * @param array<string, mixed> $server The request's $_SERVER values.
     */
    public static function check(array $server): bool {
        if (($server['HTTP_X_MOD_REQUEST'] ?? null) !== 'dashboard') {
            return false;
        }
        if (!in_array($server['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin'], true)) {
            return false;
        }
        $host = $server['HTTP_HOST'] ?? null;
        if (!is_string($host) || $host === '' || preg_match('/[\s\/\\\\?#@]/', $host) === 1) {
            return false;
        }
        $https = strtolower((string) ($server['HTTPS'] ?? ''));
        $scheme = $https !== '' && $https !== 'off' ? 'https' : 'http';
        $expected = self::originOf($scheme . '://' . $host);
        $sent = self::originOf((string) ($server['HTTP_ORIGIN'] ?? $server['HTTP_REFERER'] ?? ''));

        return $expected !== null && $sent === $expected;
    }

    /**
     * Returns "scheme://host:port" with the usual port filled in, or null for anything that is not a plain web address.
     */
    private static function originOf(string $url): ?string {
        $parts = parse_url($url);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        return "{$scheme}://{$host}:" . ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
    }
}
