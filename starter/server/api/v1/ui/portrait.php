<?php

/**
 * GET ui/npcs/{id}/portrait: the NPC's picture, for the dashboard pages.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Dao\NpcDAO;
use Mod\Lib\ApiError;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;

return function (ApiRequest $request): void {
    $portrait = NpcDAO::portrait((int) $request->path('id')) ?? throw ApiError::notFound('This NPC has no portrait.');
    ApiReply::file($portrait['content_type'], $portrait['image']);
};
