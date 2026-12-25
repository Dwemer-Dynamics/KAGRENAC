<?php

/**
 * What every speech-to-text driver does.
 */
declare(strict_types=1);

namespace Mod\Drivers\Stt;

use Mod\Core\Entities\System\Connector;

interface SttDriver {
    /** Returns the words spoken in a WAV file; empty text when nobody spoke. */
    public function transcribe(Connector $connector, string $wav): string;
}
