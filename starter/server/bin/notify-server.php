<?php

/**
 * Runs the doorbell until it is told to stop. bin/services.sh starts and stops it.
 */
declare(strict_types=1);

use Mod\Drivers\GameLink\Doorbell;
use Mod\Lib\AppConfig;
use Mod\Lib\Logger;

require __DIR__ . '/bootstrap.php';

$doorbell = new Doorbell(AppConfig::doorbellPort(), (string) AppConfig::get('token'), AppConfig::internalKey());
pcntl_async_signals(true);
pcntl_signal(SIGTERM, fn () => $doorbell->stop());
pcntl_signal(SIGINT, fn () => $doorbell->stop());
Logger::info('Doorbell', 'Started', ['port' => AppConfig::doorbellPort()]);
$doorbell->run();
Logger::info('Doorbell', 'Stopped');
