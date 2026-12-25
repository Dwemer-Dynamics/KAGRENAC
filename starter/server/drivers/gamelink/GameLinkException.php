<?php

/**
 * A question to the game that got no answer, with the code from docs/protocol.md, such as timeout or not_in_game.
 */
declare(strict_types=1);

namespace Mod\Drivers\GameLink;

use RuntimeException;

final class GameLinkException extends RuntimeException {
    /**
     * @param string $errorCode Stable code from docs/protocol.md.
     */
    public function __construct(public readonly string $errorCode) {
        parent::__construct("The game did not answer ({$errorCode}).");
    }
}
