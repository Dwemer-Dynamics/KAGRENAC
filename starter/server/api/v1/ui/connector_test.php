<?php

/**
 * POST ui/connectors/test: makes one short call with a saved connector and says how it went.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Managers\Config\ConnectorManager;

return function (ApiRequest $request): void {
    ApiReply::send(['result' => ConnectorManager::test($request->dashboardForm()->integer('id', 1, PHP_INT_MAX))]);
};
