<?php

/**
 * Talks to any service with an OpenAI-style speech address, such as PocketTTS.
 */
declare(strict_types=1);

namespace Mod\Drivers\Tts;

use Mod\Core\Entities\System\Connector;
use Mod\Lib\HttpClient;

final class OpenAiTts implements TtsDriver {
    private const TIMEOUT_MS = 30000;

    /** Asks for a WAV file. */
    public function speak(Connector $connector, string $text, string $voice): string {
        $body = ['model' => $connector->model(), 'input' => $text, 'voice' => $voice, 'response_format' => 'wav'];
        $headers = $connector->apiKey() === '' ? [] : ['Authorization' => "Bearer {$connector->apiKey()}"];

        return HttpClient::postJson($connector->url(), $body, $headers, self::TIMEOUT_MS);
    }
}
