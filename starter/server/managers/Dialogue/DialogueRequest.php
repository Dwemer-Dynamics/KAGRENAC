<?php

/**
 * One checked request from the game: who is spoken to, what was said, and what the game offers.
 */
declare(strict_types=1);

namespace Mod\Managers\Dialogue;

use Mod\Lib\Fields;

final readonly class DialogueRequest {
    /**
     * @param int|null $gameTime The game's clock now.
     * @param int|null $sessionTime The game's clock when the session began, which is when the loaded save was made.
     * @param array<string, string|int|float|bool> $context Facts the game sent along.
     * @param list<string> $offeredActions Actions the game can carry out for this NPC.
     * @param list<string> $gameMethods Questions the game can answer.
     */
    public function __construct(
        public string $requestId,
        public string $sessionId,
        public string $chainId,
        public string $npcKey,
        public string $npcName,
        public string $playerName,
        public string $inputMode,
        public string $text,
        public ?int $gameTime = null,
        public ?int $sessionTime = null,
        public array $context = [],
        public array $offeredActions = [],
        public array $gameMethods = []
    ) {
    }

    /** Reads a dialogue.request message. docs/protocol.md lists the same limits. */
    public static function fromFields(Fields $message): self {
        $npc = $message->object('npc');
        $capabilities = $message->object('capabilities');
        $requestId = $message->id('request_id', 8);

        return new self(
            $requestId,
            $message->id('session_id'),
            $message->optionalId('chain_id') ?? $requestId,
            $npc->id('id'),
            $npc->text('name', 120),
            $message->object('player')->text('name', 120),
            $message->choice('input_mode', ['text', 'voice', 'event']),
            $message->text('text', 2000, true, true),
            $message->optionalInteger('game_time', 0, PHP_INT_MAX),
            $message->optionalInteger('session_time', 0, PHP_INT_MAX),
            $message->facts('context'),
            $capabilities->names('offered_actions', 40),
            $capabilities->names('rpc_methods', 40)
        );
    }
}
