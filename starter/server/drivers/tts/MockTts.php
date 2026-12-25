<?php

/**
 * Makes a short quiet tone instead of a voice, to test playback without a voice service.
 */
declare(strict_types=1);

namespace Mod\Drivers\Tts;

use Mod\Core\Entities\System\Connector;

final class MockTts implements TtsDriver {
    private const RATE = 16000;

    /** Returns half a second of a 220 Hz tone as 16-bit mono WAV. */
    public function speak(Connector $connector, string $text, string $voice): string {
        $samples = '';
        for ($i = 0; $i < self::RATE / 2; $i++) {
            $samples .= pack('v', (int) (3000 * sin(2 * M_PI * 220 * $i / self::RATE)) & 0xFFFF);
        }
        $format = pack('vvVVvv', 1, 1, self::RATE, self::RATE * 2, 2, 16);

        return 'RIFF' . pack('V', 36 + strlen($samples)) . 'WAVEfmt ' . pack('V', 16) . $format
            . 'data' . pack('V', strlen($samples)) . $samples;
    }
}
