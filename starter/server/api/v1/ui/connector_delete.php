<?php

/**
 * POST ui/connectors/delete: deletes a connector that nothing uses.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\Fields;
use Mod\Managers\Config\ConnectorManager;

return function (ApiRequest $request): void {
    ConnectorManager::delete($request->dashboardForm()->integer('id', 1, Fields::MAX_ID));
    ApiReply::send([]);
};
