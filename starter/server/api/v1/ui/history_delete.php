<?php

/**
 * POST ui/history/delete: makes NPCs forget one line or event.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Dao\HistoryDAO;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;

return function (ApiRequest $request): void {
    HistoryDAO::delete($request->dashboardForm()->integer('id', 1, PHP_INT_MAX));
    ApiReply::send([]);
};
