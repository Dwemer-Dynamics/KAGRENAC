<?php

/**
 * Turns text into a voice and a recording into text.
 */
declare(strict_types=1);

namespace Mod\Managers\Speech;

use Mod\Core\Entities\System\Connector;
use Mod\Drivers\Stt\SttDriver;
use Mod\Drivers\Tts\TtsDriver;
use Mod\Lib\ApiError;
use Mod\Managers\Config\ConnectorManager;
use Mod\Managers\Config\Settings;
use RuntimeException;

final class SpeechManager {
    private const MAX_TRANSCRIPT = 2000;

    /** Returns the line as a WAV file, or null when voice is off or the service failed: the text is shown either way. */
    public static function speak(Settings $settings, string $text, ?string $requestId): ?string {
        if (!$settings->get('voice.enabled') || $text === '') {
            return null;
        }
        try {
            return ConnectorManager::use('tts', $settings, $requestId, fn (TtsDriver $driver, Connector $connector) => self::voice(
                $driver,
                $connector,
                $text,
                $settings->get('voice.name')
            ));
        } catch (ApiError) {
            // Already recorded with its reason.
            return null;
        }
    }

    /** Runs the voice driver and refuses anything that is not a WAV file. */
    public static function voice(TtsDriver $driver, Connector $connector, string $text, string $voice): string {
        $wav = $driver->speak($connector, $text, $voice !== '' ? $voice : $connector->voice());
        if (!self::isWav($wav)) {
            throw new RuntimeException('The voice service did not send a WAV file.');
        }

        return $wav;
    }

    /** Returns the words in a recording. */
    public static function transcribe(string $wav): string {
        if (!self::isWav($wav)) {
            throw new ApiError(400, 'bad_audio', 'The recording must be a WAV file.');
        }
        $text = ConnectorManager::use(
            'stt',
            Settings::resolve(),
            null,
            fn (SttDriver $driver, Connector $connector) => $driver->transcribe($connector, $wav)
        );

        return mb_substr(trim((string) preg_replace('/[\x00-\x20\x7F]+/', ' ', $text)), 0, self::MAX_TRANSCRIPT);
    }

    /** Tells whether the bytes start like a WAV file and hold more than its header. */
    private static function isWav(string $bytes): bool {
        return strlen($bytes) > 44 && str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WAVE';
    }
}
