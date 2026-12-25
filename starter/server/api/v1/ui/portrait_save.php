<?php

/**
 * POST ui/npcs/{id}/portrait: stores a picture (the raw body) as the NPC's portrait.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Managers\Npc\NpcManager;

return function (ApiRequest $request): void {
    $request->requireDashboard();
    NpcManager::savePortrait((int) $request->path('id'), $request->body(NpcManager::MAX_PORTRAIT_BYTES));
    ApiReply::send([]);
};
