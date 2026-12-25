<?php

/**
 * POST ui/plugins/save: turns a plugin on or off and stores its settings.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Managers\Plugin\PluginManager;

return function (ApiRequest $request): void {
    $form = $request->dashboardForm();
    PluginManager::save($form->id('id'), $form->boolean('enabled'), $form->object('settings'));
    ApiReply::send([]);
};
