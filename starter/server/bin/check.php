<?php

/**
 * Checks the code without a database: PHP syntax, the first lines of each file, and that each layer stays in its place.
 *
 * Usage: php bin/check.php. It prints every problem and exits with 1 when there is one.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Folder => patterns its files may not contain, with the reason.
const RULES = [
    'api' => [
        '/\bMod\\\\Workers\\\\|\bMod\\\\Drivers\\\\/' => 'endpoints call managers, not drivers or workers',
        '/\$_(GET|POST|FILES|COOKIE)\b|php:\/\/input/' => 'endpoints read input through ApiRequest',
    ],
    'managers' => [
        '/\$_[A-Z]+\b|php:\/\/input|\bheader\(|\becho\b/' => 'managers do not know about HTTP',
        '/\bcurl_init\b|\bfsockopen\b|\bstream_socket_|HttpClient/' => 'only drivers talk to other services',
        '/\bMod\\\\Workers\\\\/' => 'managers do not start workers',
    ],
    'drivers' => ['/\bMod\\\\(Managers|Workers)\\\\|DbManager/' => 'drivers only use entities and lib/'],
    'lib' => ['/\bMod\\\\(Core|Drivers|Managers|Workers)\\\\/' => 'lib/ depends on nothing'],
    'workers' => ['/\bcurl_init\b|HttpClient/' => 'only drivers talk to other services'],
    'ui' => [
        '/\bMod\\\\(Workers|Drivers)\\\\/' => 'pages call managers, not drivers or workers',
        '/->flush\(|::(save|delete|put|remove)[A-Za-z]*\(/' => 'pages only read; api/v1/ui/ changes things',
    ],
    'plugins' => ['/\bMod\\\\(Core|Drivers|Workers|Lib)\\\\/' => 'plugins only use PluginContext'],
];
const SQL = '/[\'"]\s*(SELECT|INSERT INTO|UPDATE|DELETE FROM|WITH)\s|->(executeStatement|executeQuery|fetch(One|Associative|AllAssociative))\(/';
const MAX_ENTRY_LINES = 60;

$root = dirname(__DIR__);
$problems = [];
$count = 0;
$files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    fn (SplFileInfo $file) => !in_array($file->getFilename(), ['vendor', '.git', 'config.inc.php'], true)
));
foreach ($files as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    $count++;
    $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    $code = (string) file_get_contents($file->getPathname());
    $folder = strtok($path, '/');
    $output = [];
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $output, $result);
    if ($result !== 0) {
        $problems[] = "{$path}: " . implode(' ', $output);
    }
    if (preg_match('~^<\?php\n\n/\*\*\n \* .+?\n \*/\ndeclare\(strict_types=1\);\n~s', $code) !== 1) {
        $problems[] = "{$path}: must start with a comment about its purpose, then declare(strict_types=1)";
    }
    foreach (RULES[$folder] ?? [] as $pattern => $reason) {
        if (preg_match($pattern, $code) === 1) {
            $problems[] = "{$path}: {$reason}";
        }
    }
    if ($folder !== 'core' && $path !== 'bin/check.php' && preg_match(SQL, $code) === 1) {
        $problems[] = "{$path}: only core/ runs SQL";
    }
    if (str_starts_with($path, 'api/v1/') && substr_count($code, "\n") > MAX_ENTRY_LINES) {
        $problems[] = "{$path}: endpoints stay under " . MAX_ENTRY_LINES . ' lines; move work to a manager';
    }
}
// Apache opens a real folder before it asks api/index.php, so such an address would never answer.
preg_match_all("~^    \['[A-Z]+', '(v1/[^']+)'~m", (string) file_get_contents("{$root}/api/index.php"), $addresses);
foreach ($addresses[1] as $address) {
    if (is_dir("{$root}/api/{$address}")) {
        $problems[] = "api/{$address}/: a folder may not have the name of an address in api/index.php";
    }
}
foreach ($problems as $problem) {
    echo "FAIL {$problem}\n";
}
echo count($problems) === 0 ? "OK: {$count} PHP files\n" : count($problems) . " problem(s) in {$count} PHP files\n";
exit($problems === [] ? 0 : 1);
