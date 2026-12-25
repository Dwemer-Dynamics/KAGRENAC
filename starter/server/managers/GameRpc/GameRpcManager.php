<?php

/**
 * Every question the server may ask the game. Each one only reads; the game decides what it answers.
 */
declare(strict_types=1);

namespace Mod\Managers\GameRpc;

use Mod\Drivers\GameLink\GameLink;
use Mod\Lib\ApiError;
use Mod\Lib\Fields;

final class GameRpcManager {
    // Names follow "thing.what". docs/protocol.md describes the parameters and answers.
    public const METHODS = ['npc.snapshot', 'player.snapshot'];
    private const DEFAULT_TIMEOUT_MS = 1500;

    /**
     * Asks one question and returns the facts in the answer. Throws GameLinkException when the game does not answer.
     *
     * @param array<string, mixed> $params
     * @return array<string, string|int|float|bool>
     */
    public static function ask(string $method, array $params): array {
        if (!in_array($method, self::METHODS, true)) {
            throw ApiError::badRequest("Unknown game method: {$method}.");
        }

        // The answer comes from the game, so it is checked like any other request.
        return (new Fields(['facts' => GameLink::rpc($method, $params, self::DEFAULT_TIMEOUT_MS)]))->facts('facts');
    }

    /**
     * Tells whether the doorbell runs and whether a game is connected to it, for the dashboard.
     *
     * @return array{running: bool, game_connected: bool}
     */
    public static function connection(): array {
        return GameLink::status();
    }
}
