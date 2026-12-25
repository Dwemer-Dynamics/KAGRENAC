<?php

/**
 * POST ui/chat: answers one line on the Test Chat page. Nothing is stored and the game does not hear it.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\Fields;
use Mod\Managers\Dialogue\DialogueManager;
use Mod\Managers\Npc\NpcManager;

return function (ApiRequest $request): void {
    $form = $request->dashboardForm();
    set_time_limit(120);
    ApiReply::send(DialogueManager::test(
        NpcManager::get($form->integer('npc_id', 1, Fields::MAX_ID)),
        $form->text('player_name', 120),
        $form->text('text', 2000, true, true)
    ));
};
