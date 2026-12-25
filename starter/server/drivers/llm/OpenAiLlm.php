<?php

/**
 * Talks to any service with an OpenAI-style chat completions address, such as OpenRouter or a local model server.
 */
declare(strict_types=1);

namespace Mod\Drivers\Llm;

use Closure;
use Mod\Core\Entities\System\Connector;
use Mod\Lib\HttpClient;
use RuntimeException;

final class OpenAiLlm implements LlmDriver {
    private const SILENCE_SECONDS = 60;
    private const MAX_EVENT_BYTES = 262144;

    /**
     * Reads the reply as server-sent events: one "data: {...}" line per piece of text.
     */
    public function stream(Connector $connector, array $messages, int $maxTokens, Closure $onText): void {
        if ($connector->model() === '') {
            throw new RuntimeException('Choose a model on the Connectors page.');
        }
        $body = ['model' => $connector->model(), 'messages' => $messages, 'max_tokens' => $maxTokens, 'stream' => true];
        $headers = $connector->apiKey() === '' ? [] : ['Authorization' => "Bearer {$connector->apiKey()}"];
        $unread = '';
        $failed = false;
        HttpClient::streamJson($connector->url(), $body, $headers, self::SILENCE_SECONDS, function (string $chunk) use (&$unread, &$failed, $onText): bool {
            $unread .= $chunk;
            while (($end = strpos($unread, "\n")) !== false) {
                $line = trim(substr($unread, 0, $end));
                $unread = substr($unread, $end + 1);
                $event = str_starts_with($line, 'data:') ? json_decode(trim(substr($line, 5)), true) : null;
                // A service can still fail after it answered HTTP 200.
                if (isset($event['error'])) {
                    $failed = true;

                    return false;
                }
                $text = $event['choices'][0]['delta']['content'] ?? null;
                if (is_string($text) && $text !== '' && !$onText($text)) {
                    return false;
                }
            }

            $failed = strlen($unread) > self::MAX_EVENT_BYTES;

            return !$failed;
        });
        if ($failed) {
            throw new RuntimeException('The model stopped with an error.');
        }
    }
}
