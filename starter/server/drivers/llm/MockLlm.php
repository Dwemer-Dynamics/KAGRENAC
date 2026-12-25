<?php

/**
 * Answers without any AI service, so an install can be tried end to end for free. Its replies say they are a test.
 */
declare(strict_types=1);

namespace Mod\Drivers\Llm;

use Closure;
use Mod\Core\Entities\System\Connector;

final class MockLlm implements LlmDriver {
    /**
     * Repeats the player's words. When the prompt offers an action and the player asks for it by name, uses it.
     */
    public function stream(Connector $connector, array $messages, int $maxTokens, Closure $onText): void {
        $said = (string) (end($messages)['content'] ?? '');
        $reply = 'This is a test reply, because no AI model is chosen yet. You said: ' . mb_substr($said, 0, 200);
        $reply = rtrim($reply, " .!?") . '. Choose a model under Connectors to hear a real answer.';
        if (preg_match_all('/\[ACTION:([a-z0-9_]+)\]/', (string) $messages[0]['content'], $offered) > 0) {
            foreach (array_unique($offered[1]) as $action) {
                if (stripos($said, str_replace('_', ' ', $action)) !== false) {
                    $reply .= " [ACTION:{$action}]";
                    break;
                }
            }
        }
        // Small pieces, as a real model sends them.
        foreach (mb_str_split($reply, 12) as $piece) {
            if (!$onText($piece)) {
                return;
            }
        }
    }
}
