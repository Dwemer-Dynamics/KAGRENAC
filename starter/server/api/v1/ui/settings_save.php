<?php

/**
 * POST ui/settings/save: stores one settings form for everyone, a profile or an NPC.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Dao\ProfileDAO;
use Mod\Lib\ApiError;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\Fields;
use Mod\Managers\Config\Settings;
use Mod\Managers\Npc\NpcManager;

return function (ApiRequest $request): void {
    $form = $request->dashboardForm();
    $scope = $form->choice('scope', ['global', 'profile', 'npc']);
    $id = $scope === 'global' ? 0 : $form->integer('scope_id', 1, Fields::MAX_ID);
    if ($scope === 'profile' && ProfileDAO::find($id) === null) {
        throw ApiError::notFound('This profile does not exist any more.');
    }
    if ($scope === 'npc') {
        NpcManager::get($id);
    }
    Settings::save($scope, $id, $form->object('values'), $form->names('names', 60));
    ApiReply::send([]);
};
