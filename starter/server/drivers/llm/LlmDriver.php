<?php

/**
 * What every language model driver does.
 */
declare(strict_types=1);

namespace Mod\Drivers\Llm;

use Closure;
use Mod\Core\Entities\System\Connector;

interface LlmDriver {
    /**
     * Asks for a reply and hands over its text as it is written. The callback returns false to stop early.
     *
     * @param list<array{role: string, content: string}> $messages
     * @param Closure(string): bool $onText
     */
    public function stream(Connector $connector, array $messages, int $maxTokens, Closure $onText): void;
}
