<?php

/**
 * Returns a fixed sentence, to test the microphone path without a speech service.
 */
declare(strict_types=1);

namespace Mod\Drivers\Stt;

use Mod\Core\Entities\System\Connector;

final class MockStt implements SttDriver {
    /** Ignores the recording. */
    public function transcribe(Connector $connector, string $wav): string {
        return 'This is a test transcript.';
    }
}
