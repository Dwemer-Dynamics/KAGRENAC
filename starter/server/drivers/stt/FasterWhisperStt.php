<?php

/**
 * Talks to DwemerDistro's Faster Whisper service, which answers with plain text or JSON.
 */
declare(strict_types=1);

namespace Mod\Drivers\Stt;

use CURLStringFile;
use Mod\Core\Entities\System\Connector;
use Mod\Lib\HttpClient;

final class FasterWhisperStt implements SttDriver {
    private const TIMEOUT_MS = 30000;

    /** Sends the recording as a form. */
    public function transcribe(Connector $connector, string $wav): string {
        $form = ['audio_file' => new CURLStringFile($wav, 'speech.wav', 'audio/wav')];
        $reply = HttpClient::postForm($connector->url(), $form, [], self::TIMEOUT_MS);
        $decoded = json_decode($reply, true);

        return match (true) {
            is_string($decoded) => $decoded,
            is_string($decoded['text'] ?? null) => $decoded['text'],
            default => $reply,
        };
    }
}
