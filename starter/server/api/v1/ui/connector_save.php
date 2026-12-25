<?php

/**
 * POST ui/connectors/save: adds or changes a connector.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\Fields;
use Mod\Managers\Config\ConnectorManager;

return function (ApiRequest $request): void {
    $form = $request->dashboardForm();
    // Without a new key the saved one stays; "remove_key" deletes it.
    $apiKey = $form->boolean('remove_key') ? '' : ($form->text('api_key', 500, false) ?: null);
    $id = ConnectorManager::save($form->optionalInteger('id', 1, Fields::MAX_ID), $form->choice('kind', array_keys(ConnectorManager::KINDS)), [
        'name' => $form->text('name', 80),
        'driver' => $form->text('driver', 40),
        'url' => $form->text('url', 500, false),
        'model' => $form->text('model', 200, false),
        'voice' => $form->text('voice', 200, false),
    ], $apiKey);
    ApiReply::send(['id' => $id]);
};
