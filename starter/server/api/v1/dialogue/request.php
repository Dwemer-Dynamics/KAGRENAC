<?php

/**
 * POST dialogue/request: accepts what the player said, answers 202 at once, then makes the reply line by line.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Managers\Dialogue\DialogueManager;
use Mod\Managers\Dialogue\DialogueRequest;

return function (ApiRequest $request): void {
    $dialogue = DialogueRequest::fromFields($request->gameMessage('dialogue.request'));
    [$npc, $historyId] = DialogueManager::accept($dialogue);
    set_time_limit(180);
    ApiReply::sendThen(
        ['type' => 'dialogue.accepted', 'request_id' => $dialogue->requestId],
        202,
        fn () => DialogueManager::answer($dialogue, $npc, $historyId)
    );
};
