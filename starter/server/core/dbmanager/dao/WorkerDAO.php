<?php

/**
 * Stores the last run of each background job, keeps two copies from running together, and clears old records.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager\Dao;

final class WorkerDAO extends AbstractDAO {
    /** Reserves a job for this process until it ends. Returns false when another process is running it. */
    public static function reserve(string $worker): bool {
        return (bool) self::sql()->fetchOne('SELECT pg_try_advisory_lock(hashtext(?))', ["example-mod-worker-{$worker}"]);
    }

    /** Stores how a run went. */
    public static function record(string $worker, string $status, int $units, int $durationMs, string $detail): void {
        self::sql()->executeStatement(
            'INSERT INTO worker_runs (worker, status, units, duration_ms, detail) VALUES (?, ?, ?, ?, ?)
             ON CONFLICT (worker) DO UPDATE SET status = EXCLUDED.status, units = EXCLUDED.units,
                duration_ms = EXCLUDED.duration_ms, detail = EXCLUDED.detail, finished_at = now()',
            [$worker, $status, $units, $durationMs, $detail]
        );
    }

    /**
     * Returns the last run of every job by name.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function runs(): array {
        return self::sql()->fetchAllAssociativeIndexed(
            'SELECT worker, status, units, duration_ms, detail, finished_at FROM worker_runs'
        );
    }

    /** Deletes connector call records older than the given days. */
    public static function deleteCallsOlderThan(int $days): int {
        return (int) self::sql()->executeStatement(
            'DELETE FROM connector_calls WHERE created_at < now() - make_interval(days => ?)',
            [$days]
        );
    }
}
