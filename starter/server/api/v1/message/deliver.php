<?php

/**
 * GET messages/{id}: hands one line to the game, once.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Managers\Message\MessageManager;

return function (ApiRequest $request): void {
    $request->requireGame();
    ApiReply::send(MessageManager::deliver((int) $request->path('id'), $request->query()->id('session_id')));
};
