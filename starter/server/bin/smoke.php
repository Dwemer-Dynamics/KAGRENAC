<?php

/**
 * Plays a whole dialogue against a running server, as a game would, and checks every step.
 *
 * Usage: php bin/smoke.php [http address of this server]. Without an address it starts PHP's own web server.
 *
 * Use an empty test database with the test connectors, never a player's: it adds a test NPC and test lines.
 */
declare(strict_types=1);

use Mod\Lib\AppConfig;

require __DIR__ . '/bootstrap.php';

/** Sends one request to the server and returns the HTTP status and the decoded body. */
function call(string $method, string $path, ?array $body = null, ?string $token = null): array {
    global $server;
    $curl = curl_init("{$server}/api/{$path}");
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . ($token ?? AppConfig::get('token')), 'Content-Type: application/json'],
    ]);
    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $reply = (string) curl_exec($curl);

    return [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), json_decode($reply, true) ?? $reply];
}

/** Prints one step and stops at the first failure. */
function step(string $name, bool $ok, mixed $seen = null): void {
    global $web;
    echo ($ok ? 'OK    ' : 'FAIL  ') . $name . "\n";
    if (!$ok) {
        echo '      ' . json_encode($seen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        if ($web !== null) {
            proc_terminate($web);
        }
        exit(1);
    }
}

/** Returns the lines waiting for the session, asking until one is there or five seconds are over. */
function waiting(string $session): array {
    for ($i = 0; $i < 50; $i++) {
        $messages = call('GET', "v1/messages?session_id={$session}")[1]['messages'] ?? [];
        if ($messages !== []) {
            return $messages;
        }
        usleep(100000);
    }

    return [];
}

$web = null;
$server = rtrim($argv[1] ?? '', '/');
if ($server === '') {
    $port = random_int(20000, 27000);
    $server = "http://127.0.0.1:{$port}";
    // Several workers, because a reply is still being made while the test asks for its lines.
    putenv('PHP_CLI_SERVER_WORKERS=4');
    $log = sys_get_temp_dir() . "/example-mod-smoke-{$port}.log";
    echo "Server output: {$log}\n";
    $web = proc_open(
        [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', dirname(__DIR__), __DIR__ . '/dev-router.php'],
        [1 => ['file', $log, 'w'], 2 => ['file', $log, 'a']],
        $pipes
    );
    usleep(700000);
}

[$status, $health] = call('GET', 'health.php');
step('Health says the server is ready', $status === 200 && ($health['ok'] ?? false) && in_array(2, $health['protocols'], true), $health);

$session = 'smoke-' . bin2hex(random_bytes(6));
$request = fn (string $id, string $text, int $protocol = 2) => [
    'protocol' => $protocol, 'type' => 'dialogue.request', 'request_id' => "{$session}-{$id}", 'session_id' => $session,
    'game_time' => 1000, 'npc' => ['id' => 'smoke-npc', 'name' => 'Smoke Test'], 'player' => ['name' => 'Smoke Player'],
    'input_mode' => 'text', 'text' => $text, 'context' => ['place' => 'Test room'],
    'capabilities' => ['offered_actions' => ['wave']],
];
[$status, $reply] = call('POST', 'v1/dialogue/request', $request('auth-001', 'Hello'), 'wrong');
step('A wrong token is refused', $status === 401, $reply);
[$status, $reply] = call('POST', 'v1/dialogue/request', $request('proto-01', 'Hello', 1));
step('An older protocol is refused', $status === 400 && $reply['error']['code'] === 'unsupported_protocol', $reply);
[$status, $reply] = call('GET', 'v1/dialogue/request');
step('A wrong method is refused', $status === 405, $reply);

[$status, $reply] = call('POST', 'v1/dialogue/request', $request('first-01', 'Good day to you'));
step('A request is accepted at once', $status === 202 && $reply['type'] === 'dialogue.accepted', $reply);
[$status, $reply] = call('POST', 'v1/dialogue/request', $request('first-01', 'Good day to you'));
step('The same request is refused the second time', $status === 409 && $reply['error']['code'] === 'duplicate_request', $reply);

$lines = [];
$next = 0;
while ($next !== null && ($messages = waiting($session)) !== []) {
    foreach ($messages as $message) {
        [$status, $line] = call('GET', "v1/messages/{$message['message_id']}?session_id={$session}");
        step("Line {$next} arrives in order", $status === 200 && $line['segment']['index'] === $next && $line['text'] !== '', $line);
        $lines[] = $line;
        $next = $line['segment']['count'] === $next + 1 ? null : $next + 1;
    }
}
step('The last line says it is the last', $next === null && count($lines) > 1, $lines);
$first = $lines[0]['message_id'];
[$status, $reply] = call('GET', "v1/messages/{$first}?session_id={$session}");
step('A line is delivered only once', $status === 404 && $reply['error']['code'] === 'unknown_message', $reply);

$spoken = fn (string $state) => ['protocol' => 2, 'type' => 'dialogue.spoken', 'session_id' => $session, 'message_id' => $first, 'status' => $state];
[$status, $reply] = call('POST', 'v1/dialogue/spoken', $spoken('started'));
step('The game can report a line as started', $status === 200, $reply);
[$status, $reply] = call('POST', 'v1/dialogue/spoken', $spoken('finished'));
step('The game can report it as finished', $status === 200, $reply);
[$status, $reply] = call('POST', 'v1/dialogue/spoken', ['message_id' => 999999999] + $spoken('finished'));
step('A report about an unknown line is refused', $status === 404, $reply);

call('POST', 'v1/dialogue/request', $request('second-1', 'What is your name?'));
$old = waiting($session);
step('A second request is answered', $old !== []);
call('POST', 'v1/dialogue/request', $request('third-01', 'Never mind'));
[$status] = call('GET', "v1/messages/{$old[0]['message_id']}?session_id={$session}");
step('A newer request drops the old lines', $status === 404, $status);
[$status, $reply] = call('POST', 'v1/dialogue/cancel', ['protocol' => 2, 'type' => 'dialogue.cancel', 'session_id' => $session]);
step('The game can cancel everything', $status === 200, $reply);
usleep(500000);
step('Nothing waits after a cancel', call('GET', "v1/messages?session_id={$session}")[1]['messages'] === []);

[$status, $reply] = call('POST', 'v1/events/record', [
    'protocol' => 2, 'type' => 'game.event', 'session_id' => $session, 'player' => ['name' => 'Smoke Player'],
    'text' => 'It started to rain.', 'game_time' => 1100,
]);
step('An event is stored', $status === 201, $reply);
[$status, $reply] = call('POST', 'v1/ui/chat', ['npc_id' => 1, 'player_name' => 'X', 'text' => 'Hi']);
step('The dashboard API refuses other senders', $status === 403, $reply);

if ($web !== null) {
    proc_terminate($web);
}
echo "All steps passed.\n";
