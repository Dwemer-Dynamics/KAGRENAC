<?php

/**
 * POST ui/npcs/forget: deletes everything an NPC remembers, and keeps its description.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Dao\HistoryDAO;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\Fields;

return function (ApiRequest $request): void {
    HistoryDAO::deleteForNpc($request->dashboardForm()->integer('id', 1, Fields::MAX_ID));
    ApiReply::send([]);
};
