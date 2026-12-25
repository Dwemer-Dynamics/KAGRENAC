<?php

/**
 * POST ui/npcs/save: stores what the player wrote about an NPC and its profile.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\Fields;
use Mod\Managers\Npc\NpcManager;

return function (ApiRequest $request): void {
    $form = $request->dashboardForm();
    NpcManager::describe(
        $form->integer('id', 1, Fields::MAX_ID),
        $form->text('biography', 8000, false, true),
        $form->text('personality', 8000, false, true),
        $form->optionalInteger('profile_id', 1, Fields::MAX_ID)
    );
    ApiReply::send([]);
};
