<?php

/**
 * What every background job shares: one copy at a time, a time limit, and a record of the last run.
 *
 * To add a job, extend this class and add it to ALL.
 */
declare(strict_types=1);

namespace Mod\Workers;

use Mod\Core\DbManager\Dao\WorkerDAO;
use Mod\Lib\Logger;
use Throwable;

abstract class AbstractWorker {
    public const ALL = [
        'maintenance' => MaintenanceWorker::class,
        'plugin-events' => PluginEventWorker::class,
        'memory' => MemoryWorker::class,
    ];
    public const DONE = 'done';
    public const IDLE = 'idle';
    public const MORE = 'more pending';
    public const FAILED = 'failed';

    // A run stops starting new steps after this time.
    public const MAX_SECONDS = 60;
    public const EVERY_SECONDS = 60;
    protected const MAX_STEPS = 20;

    /** Does one small, finished step. Returns false when there is nothing left to do. */
    abstract protected function step(): bool;

    /**
     * Runs steps until there is nothing left or a limit is reached, records the run and returns its status.
     */
    final public function run(): string {
        $name = (string) array_search(static::class, self::ALL, true);
        if (!WorkerDAO::reserve($name)) {
            return self::IDLE;
        }
        $started = hrtime(true);
        $steps = 0;
        $detail = '';
        try {
            do {
                $more = $this->step();
                $steps += $more ? 1 : 0;
            } while ($more && $steps < static::MAX_STEPS && hrtime(true) - $started < static::MAX_SECONDS * 1e9);
            $status = $more ? self::MORE : ($steps > 0 ? self::DONE : self::IDLE);
        } catch (Throwable $error) {
            Logger::exception('Worker', "{$name} failed", $error);
            $detail = mb_substr($error->getMessage(), 0, 300);
            $status = self::FAILED;
        }
        WorkerDAO::record($name, $status, $steps, intdiv(hrtime(true) - $started, 1000000), $detail);

        return $status;
    }
}
