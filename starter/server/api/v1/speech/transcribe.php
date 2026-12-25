<?php

/**
 * POST speech/transcribe: turns a WAV recording (the raw body) into text. The game then sends that text as dialogue.
 */
declare(strict_types=1);

use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Managers\Speech\SpeechManager;

return function (ApiRequest $request): void {
    $request->requireGame();
    ApiReply::send(['type' => 'speech.transcript', 'text' => SpeechManager::transcribe($request->body(10485760))]);
};
