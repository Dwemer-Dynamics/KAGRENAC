<?php

/**
 * Summarizes older conversations when Long-Term Memory is on.
 */
declare(strict_types=1);

namespace Mod\Workers;

use Mod\Managers\Dialogue\MemoryManager;

final class MemoryWorker extends AbstractWorker {
    public const EVERY_SECONDS = 60;
    protected const MAX_STEPS = 3;

    /** Summarizes one conversation. */
    protected function step(): bool {
        return MemoryManager::summarizeNext();
    }
}
