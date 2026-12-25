<?php

/**
 * Starts each background job when it is due, one at a time per job, and ends one that takes too long.
 *
 * Every run is its own process, so a job that crashes or leaks memory never stops the others.
 */
declare(strict_types=1);

use Mod\Lib\Logger;
use Mod\Workers\AbstractWorker;

const MORE_WORK_SECONDS = 1;
const MAX_WAIT_SECONDS = 600;
// Enough for one call to a language model.
const LAST_STEP_SECONDS = 180;

require __DIR__ . '/bootstrap.php';

$running = true;
pcntl_async_signals(true);
foreach ([SIGTERM, SIGINT] as $signal) {
    pcntl_signal($signal, function () use (&$running): void {
        $running = false;
    });
}
Logger::info('Supervisor', 'Started');
$jobs = array_map(
    fn (string $class) => ['every' => $class::EVERY_SECONDS, 'due' => time(), 'process' => null, 'ends' => 0, 'failures' => 0],
    AbstractWorker::ALL
);
while ($running) {
    foreach ($jobs as $name => &$job) {
        if ($job['process'] === null && time() >= $job['due']) {
            $job['process'] = proc_open([PHP_BINARY, __DIR__ . '/worker.php', $name], [1 => ['file', '/dev/null', 'w'], 2 => STDERR], $pipes) ?: null;
            $job['ends'] = time() + AbstractWorker::MAX_SECONDS + LAST_STEP_SECONDS;
            if ($job['process'] === null) {
                $job['due'] = time() + $job['every'];
            }
            continue;
        }
        $state = $job['process'] === null ? null : proc_get_status($job['process']);
        if ($state === null || ($state['running'] && time() < $job['ends'])) {
            continue;
        }
        if ($state['running']) {
            Logger::warning('Supervisor', "{$name} took too long and was ended");
            proc_terminate($job['process'], SIGKILL);
            $state['exitcode'] = 1;
        }
        proc_close($job['process']);
        $job['process'] = null;
        // A job that keeps failing is tried less and less often.
        $job['failures'] = in_array($state['exitcode'], [0, 10], true) ? 0 : $job['failures'] + 1;
        $job['due'] = time() + match (true) {
            $job['failures'] > 0 => max($job['every'], min(MAX_WAIT_SECONDS, $job['every'] * 2 ** min($job['failures'], 10))),
            $state['exitcode'] === 10 => MORE_WORK_SECONDS,
            default => $job['every'],
        };
    }
    unset($job);
    usleep(250000);
}
foreach ($jobs as $job) {
    if ($job['process'] !== null) {
        // Every job works in small finished steps, so ending one loses at most the step in progress.
        proc_terminate($job['process']);
        proc_close($job['process']);
    }
}
Logger::info('Supervisor', 'Stopped');
