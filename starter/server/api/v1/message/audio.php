<?php

/**
 * GET messages/{id}/audio: the voice of a line the game fetched, as a WAV file.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Dao\MessageDAO;
use Mod\Lib\ApiError;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;

return function (ApiRequest $request): void {
    $request->requireGame();
    $audio = MessageDAO::audio((int) $request->path('id'), $request->query()->id('session_id'))
        ?? throw ApiError::notFound('This line has no voice.');
    ApiReply::file('audio/wav', $audio);
};
