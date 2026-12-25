<?php

/**
 * Hands stored events to plugins, away from the game's requests, so a slow plugin never delays a reply.
 */
declare(strict_types=1);

namespace Mod\Workers;

use Mod\Managers\Plugin\PluginManager;

final class PluginEventWorker extends AbstractWorker {
    public const EVERY_SECONDS = 5;

    /** Handles one event. */
    protected function step(): bool {
        return PluginManager::runNextEvent();
    }
}
