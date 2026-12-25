<?php

/**
 * POST dialogue/spoken: the game reports what happened to a line it fetched.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Managers\Message\MessageManager;

return function (ApiRequest $request): void {
    $message = $request->gameMessage('dialogue.spoken');
    MessageManager::spoken(
        $message->integer('message_id', 1, PHP_INT_MAX),
        $message->id('session_id'),
        $message->choice('status', ['started', 'finished', 'interrupted', 'skipped']),
        $message->optionalInteger('game_time', 0, PHP_INT_MAX)
    );
    ApiReply::send([]);
};
