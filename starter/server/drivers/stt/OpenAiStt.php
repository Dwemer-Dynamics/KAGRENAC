<?php

/**
 * Talks to any service with an OpenAI-style transcription address, such as Parakeet.
 */
declare(strict_types=1);

namespace Mod\Drivers\Stt;

use CURLStringFile;
use Mod\Core\Entities\System\Connector;
use Mod\Lib\HttpClient;
use RuntimeException;

final class OpenAiStt implements SttDriver {
    private const TIMEOUT_MS = 30000;

    /** Sends the recording as a form and reads "text" from the reply. */
    public function transcribe(Connector $connector, string $wav): string {
        $form = ['file' => new CURLStringFile($wav, 'speech.wav', 'audio/wav'), 'model' => $connector->model()];
        $headers = $connector->apiKey() === '' ? [] : ['Authorization' => "Bearer {$connector->apiKey()}"];
        $reply = json_decode(HttpClient::postForm($connector->url(), $form, $headers, self::TIMEOUT_MS), true);
        if (!is_string($reply['text'] ?? null)) {
            throw new RuntimeException('The speech service sent a reply without text.');
        }

        return $reply['text'];
    }
}
