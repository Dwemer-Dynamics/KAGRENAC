<?php

/**
 * POST events/record: stores something that happened, so NPCs can know about it later. Nobody answers.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Managers\Dialogue\DialogueManager;

return function (ApiRequest $request): void {
    $message = $request->gameMessage('game.event');
    // Without an NPC, every NPC knows about it.
    $npc = $message->has('npc') ? $message->object('npc') : null;
    DialogueManager::recordEvent(
        $message->id('session_id'),
        $message->object('player')->text('name', 120),
        $npc?->id('id'),
        $npc?->text('name', 120),
        $message->text('text', 500),
        $message->optionalInteger('game_time', 0, PHP_INT_MAX),
        $message->optionalInteger('session_time', 0, PHP_INT_MAX)
    );
    ApiReply::send([], 201);
};
