<?php

/**
 * POST ui/npcs/{id}/portrait/delete: removes the NPC's portrait.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Dao\NpcDAO;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;

return function (ApiRequest $request): void {
    $request->requireDashboard();
    NpcDAO::deletePortrait((int) $request->path('id'));
    ApiReply::send([]);
};
