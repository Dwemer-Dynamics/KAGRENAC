<?php

/**
 * POST ui/npcs/delete: deletes an NPC and everything it remembers. The game adds it again when it is next met.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Dao\NpcDAO;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\Fields;
use Mod\Managers\Npc\NpcManager;

return function (ApiRequest $request): void {
    NpcDAO::delete(NpcManager::get($request->dashboardForm()->integer('id', 1, Fields::MAX_ID)));
    ApiReply::send([]);
};
