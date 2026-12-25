<?php

/**
 * What every text-to-speech driver does.
 */
declare(strict_types=1);

namespace Mod\Drivers\Tts;

use Mod\Core\Entities\System\Connector;

interface TtsDriver {
    /** Returns the text spoken by the given voice, as a WAV file. */
    public function speak(Connector $connector, string $text, string $voice): string;
}
