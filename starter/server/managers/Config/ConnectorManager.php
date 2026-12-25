<?php

/**
 * Chooses the connector a setting names, runs its driver, and records how each call went.
 */
declare(strict_types=1);

namespace Mod\Managers\Config;

use Closure;
use Mod\Core\DbManager\Dao\ConnectorDAO;
use Mod\Core\DbManager\Dao\SettingDAO;
use Mod\Core\Entities\System\Connector;
use Mod\Drivers\Llm\LlmDriver;
use Mod\Drivers\Llm\MockLlm;
use Mod\Drivers\Llm\OpenAiLlm;
use Mod\Drivers\Stt\FasterWhisperStt;
use Mod\Drivers\Stt\MockStt;
use Mod\Drivers\Stt\OpenAiStt;
use Mod\Drivers\Stt\SttDriver;
use Mod\Drivers\Tts\MockTts;
use Mod\Drivers\Tts\OpenAiTts;
use Mod\Drivers\Tts\TtsDriver;
use Mod\Lib\ApiError;
use Mod\Lib\Logger;
use Mod\Managers\Speech\SpeechManager;
use RuntimeException;
use Throwable;

final class ConnectorManager {
    // Add a driver here to make it available on the Connectors page.
    public const DRIVERS = [
        'llm' => [
            'openai' => ['label' => 'OpenAI-Compatible Chat', 'class' => OpenAiLlm::class],
            'mock' => ['label' => 'Test Replies (No AI)', 'class' => MockLlm::class],
        ],
        'tts' => [
            'openai' => ['label' => 'OpenAI-Compatible Speech', 'class' => OpenAiTts::class],
            'mock' => ['label' => 'Test Voice (No AI)', 'class' => MockTts::class],
        ],
        'stt' => [
            'openai' => ['label' => 'OpenAI-Compatible Transcription', 'class' => OpenAiStt::class],
            'faster_whisper' => ['label' => 'Faster Whisper', 'class' => FasterWhisperStt::class],
            'mock' => ['label' => 'Test Transcript (No AI)', 'class' => MockStt::class],
        ],
    ];
    public const KINDS = ['llm' => 'Language Models', 'tts' => 'Voice Services', 'stt' => 'Speech Recognition'];

    /**
     * Runs one call with the connector the settings choose. It never switches to another service by itself.
     *
     * @template T
     * @param Closure(object, Connector): T $call Receives the driver and the connector.
     * @return T
     */
    public static function use(string $kind, Settings $settings, ?string $requestId, Closure $call): mixed {
        $id = $settings->get("connector.{$kind}");
        $connector = $id === null ? null : ConnectorDAO::find($id);
        if ($connector === null) {
            throw new ApiError(502, "{$kind}_unavailable", 'No service is chosen under Settings.');
        }

        return self::run($connector, $requestId, $call);
    }

    /**
     * Runs one call with a given connector and records its result. Failures reach the caller as one plain error;
     * the details go to the log and the Activity page.
     *
     * @template T
     * @param Closure(object, Connector): T $call
     * @return T
     */
    public static function run(Connector $connector, ?string $requestId, Closure $call): mixed {
        $started = hrtime(true);
        $elapsed = fn (): int => intdiv(hrtime(true) - $started, 1000000);
        try {
            $driver = self::DRIVERS[$connector->kind()][$connector->driver()]['class'] ?? throw new RuntimeException('Unknown driver.');
            if ($connector->driver() !== 'mock' && $connector->url() === '') {
                throw new RuntimeException('The connector has no address.');
            }
            $result = $call(new $driver(), $connector);
            ConnectorDAO::recordCall($connector->kind(), $connector->name(), $requestId, true, $elapsed(), '');

            return $result;
        } catch (Throwable $error) {
            $detail = mb_substr($error->getMessage(), 0, 300);
            Logger::exception('Connector', "{$connector->name()} failed", $error, 'warning');
            ConnectorDAO::recordCall($connector->kind(), $connector->name(), $requestId, false, $elapsed(), $detail);
            throw new ApiError(502, "{$connector->kind()}_unavailable", "{$connector->name()}: {$detail}");
        }
    }

    /** Makes one short call with a saved connector and returns a sentence about the result. */
    public static function test(int $id): string {
        $connector = ConnectorDAO::find($id) ?? throw ApiError::notFound('This connector does not exist any more.');

        return self::run($connector, null, fn (object $driver, Connector $connector) => match (true) {
            $driver instanceof LlmDriver => self::testModel($driver, $connector),
            $driver instanceof TtsDriver => 'Voice received: '
                . intdiv(strlen(SpeechManager::voice($driver, $connector, 'This is a test of the voice.', '')), 1024) . ' KB.',
            // A test tone holds no words, so any answer shows that the service works.
            $driver instanceof SttDriver => 'The service answered: "'
                . mb_substr($driver->transcribe($connector, (new MockTts())->speak($connector, '', '')), 0, 200) . '"',
        });
    }

    /** Asks a model for a few words. */
    private static function testModel(LlmDriver $driver, Connector $connector): string {
        $reply = '';
        $messages = [['role' => 'system', 'content' => 'Answer in one short sentence.'], ['role' => 'user', 'content' => 'Are you there?']];
        $driver->stream($connector, $messages, 200, function (string $text) use (&$reply): bool {
            $reply .= $text;

            return mb_strlen($reply) < 300;
        });
        if (trim($reply) === '') {
            throw new RuntimeException('The model sent no text.');
        }

        return 'The model answered: "' . mb_substr(trim($reply), 0, 300) . '"';
    }

    /**
     * Stores a connector from the dashboard and returns its id.
     *
     * The saved key is kept only while the address keeps its host: a changed address never receives the old key.
     *
     * @param array{name: string, driver: string, url: string, model: string, voice: string} $values
     * @param string|null $apiKey A new key, empty text to remove it, or null to keep the saved one.
     */
    public static function save(?int $id, string $kind, array $values, ?string $apiKey): int {
        $connector = $id === null ? new Connector($kind) : ConnectorDAO::find($id);
        if ($connector === null) {
            throw ApiError::notFound('This connector does not exist any more.');
        }
        if (!isset(self::DRIVERS[$connector->kind()][$values['driver']])) {
            throw ApiError::badRequest('Unknown driver.');
        }
        if ($values['driver'] !== 'mock' && preg_match('~^https?://[^/\s@]+(/\S*)?$~Di', $values['url']) !== 1) {
            throw ApiError::badRequest('The address must start with http:// or https:// and hold no user name.');
        }
        foreach (ConnectorDAO::ofKind($connector->kind()) as $other) {
            if ($other->id() !== $connector->id() && $other->name() === $values['name']) {
                throw ApiError::badRequest('Another connector already has this name.');
            }
        }
        $origin = fn (string $url): array => array_intersect_key((array) parse_url(strtolower($url)), ['scheme' => 1, 'host' => 1, 'port' => 1]);
        if ($apiKey === null && $origin($connector->url()) !== $origin($values['url'])) {
            $apiKey = '';
        }
        $connector->describe($values['name'], $values['driver'], $values['url'], $values['model'], $values['voice']);
        if ($apiKey !== null) {
            $connector->changeApiKey($apiKey);
        }
        ConnectorDAO::save($connector);

        return (int) $connector->id();
    }

    /** Deletes a connector that nothing uses. */
    public static function delete(int $id): void {
        $connector = ConnectorDAO::find($id) ?? throw ApiError::notFound('This connector does not exist any more.');
        if (SettingDAO::isUsed("connector.{$connector->kind()}", $id)) {
            throw new ApiError(409, 'in_use', 'This connector is in use. Choose another one under Settings, Profiles or NPCs first.');
        }
        ConnectorDAO::delete($connector);
    }
}
