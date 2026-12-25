<?php

/**
 * POST dialogue/cancel: stops replies the player no longer wants: one request, one chain, one NPC or the whole session.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Managers\Dialogue\DialogueManager;

return function (ApiRequest $request): void {
    $message = $request->gameMessage('dialogue.cancel');
    ApiReply::send(['cancelled' => DialogueManager::cancel(
        $message->id('session_id'),
        $message->optionalId('npc_id'),
        $message->optionalId('request_id'),
        $message->optionalId('chain_id')
    )]);
};
