<?php

/**
 * Ends lost requests and removes what is no longer needed: old lines and voices, finished sessions and call records.
 * Never conversations.
 */
declare(strict_types=1);

namespace Mod\Workers;

use Mod\Core\DbManager\Dao\DialogueDAO;
use Mod\Core\DbManager\Dao\MessageDAO;
use Mod\Core\DbManager\Dao\WorkerDAO;
use Mod\Managers\Dialogue\DialogueManager;

final class MaintenanceWorker extends AbstractWorker {
    public const EVERY_SECONDS = 300;
    private const KEEP_SESSIONS_DAYS = 14;
    private const KEEP_CALLS_DAYS = 14;

    /** Handles each kind of old record once. */
    protected function step(): bool {
        $changed = DialogueManager::closeLost()
            + MessageDAO::expire()
            + DialogueDAO::deleteSessionsOlderThan(self::KEEP_SESSIONS_DAYS)
            + WorkerDAO::deleteCallsOlderThan(self::KEEP_CALLS_DAYS);

        return $changed > 0;
    }
}
