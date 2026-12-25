<?php

/**
 * GET messages: lists the lines that wait for a session. The game asks while its doorbell connection is down.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Dao\MessageDAO;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;

return function (ApiRequest $request): void {
    $request->requireGame();
    ApiReply::send(['messages' => MessageDAO::waiting($request->query()->id('session_id'))]);
};
