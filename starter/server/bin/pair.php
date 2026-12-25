<?php

/**
 * Writes the private config.json a game client needs: this server's address and token.
 *
 * Usage: php bin/pair.php --out /home/dwemer/example-mod-client.json --server-url http://192.168.1.20:19000/ExampleModServer/server
 *
 * Copy the file next to the client on the game PC, then delete this copy. The token is never printed. The file must be
 * new, outside this server's folder and the web folder, in a folder only you can write to.
 */
declare(strict_types=1);

use Mod\Lib\AppConfig;

const WEB_FOLDER = '/var/www/html';

require __DIR__ . '/bootstrap.php';

/** Prints why nothing was written and stops. */
function refuse(string $reason): never {
    fwrite(STDERR, "pair: {$reason}\n");
    exit(1);
}

$options = getopt('', ['out:', 'server-url:']);
$out = $options['out'] ?? '';
$url = rtrim($options['server-url'] ?? '', '/');
if (!is_string($out) || !str_starts_with($out, '/') || preg_match('~^https?://[^/\s@?#]+(/[A-Za-z0-9._\~/-]*)?$~D', $url) !== 1) {
    refuse('usage: php bin/pair.php --out <new file> --server-url <http address of this server, as the game PC sees it>');
}
$folder = realpath(dirname($out));
if ($folder === false) {
    refuse('the folder for --out does not exist.');
}
foreach ([realpath(__DIR__ . '/..'), WEB_FOLDER, (string) realpath(WEB_FOLDER)] as $public) {
    if ($public !== '' && str_starts_with("{$folder}/", "{$public}/")) {
        refuse("--out must be outside {$public}, so a browser can never open it.");
    }
}
if (fileowner($folder) !== posix_geteuid() || (fileperms($folder) & 0022) !== 0) {
    refuse("{$folder} must belong to you, and nobody else may write to it.");
}
$json = json_encode(
    ['server_url' => $url, 'token' => AppConfig::get('token'), 'timeout_seconds' => 15],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
);
// "x" refuses an existing file, so nothing is ever replaced.
umask(0077);
$file = is_link("{$folder}/" . basename($out)) ? false : @fopen("{$folder}/" . basename($out), 'x');
if ($file === false || fwrite($file, "{$json}\n") !== strlen($json) + 1 || !fclose($file)) {
    refuse('the file already exists or could not be written.');
}
echo "Wrote {$out}. It holds this server's token: copy it to the game PC, then delete it here.\n";
