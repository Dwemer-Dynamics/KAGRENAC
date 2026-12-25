<?php

/**
 * Runs one dialogue: accepts the request, asks the model, and publishes each line as soon as it is ready.
 */
declare(strict_types=1);

namespace Mod\Managers\Dialogue;

use Closure;
use Mod\Core\DbManager\Dao\DialogueDAO;
use Mod\Core\DbManager\Dao\HistoryDAO;
use Mod\Core\DbManager\Dao\NpcDAO;
use Mod\Core\DbManager\Database;
use Mod\Core\Entities\System\Connector;
use Mod\Core\Entities\System\Npc;
use Mod\Drivers\Llm\LlmDriver;
use Mod\Lib\ApiError;
use Mod\Lib\Logger;
use Mod\Managers\Config\ConnectorManager;
use Mod\Managers\Config\Settings;
use Mod\Managers\GameRpc\GameRpcManager;
use Mod\Managers\Message\MessageManager;
use Mod\Managers\Plugin\PluginManager;
use Mod\Managers\Speech\SpeechManager;
use Throwable;

final class DialogueManager {
    /**
     * Stores the request and makes it the only current one of its conversation. Nothing is asked from a model yet, so
     * the game gets its answer at once.
     *
     * @return array{Npc, int} Who should answer, and the id of the request's own row in the history.
     */
    public static function accept(DialogueRequest $request): array {
        return Database::transaction(function () use ($request): array {
            self::beginSession($request->sessionId, $request->playerName, $request->sessionTime ?? $request->gameTime);
            $npc = NpcDAO::meet($request->npcKey, $request->npcName);
            $npcId = (int) $npc->id();
            $generation = DialogueDAO::nextGeneration($request->sessionId, $npcId);
            DialogueDAO::cancel($request->sessionId, $npcId, null, null);
            if (!DialogueDAO::add($request->requestId, $request->sessionId, $npcId, $request->chainId, $generation, $request->inputMode)) {
                throw new ApiError(409, 'duplicate_request', 'This request_id was used before.');
            }
            [$speaker, $name] = $request->inputMode === 'event' ? ['event', 'Event'] : ['player', $request->playerName];
            $historyId = HistoryDAO::add($request->sessionId, $npcId, $request->playerName, $speaker, $name, $request->text, $request->gameTime);

            return [$npc, $historyId];
        });
    }

    /**
     * Makes and publishes the reply to an accepted request. Failures are published too, so the game never waits for
     * nothing.
     */
    public static function answer(DialogueRequest $request, Npc $npc, int $historyId): void {
        $index = 0;
        $hasVoice = true;
        try {
            $settings = Settings::resolve($npc);
            $publish = function (string $text, bool $last, array $actions) use ($request, $settings, &$index, &$hasVoice): bool {
                if (!DialogueDAO::isCurrent($request->requestId)) {
                    return false;
                }
                // After one failure the rest of the reply is text only, so a broken voice service delays it only once.
                $audio = $hasVoice ? SpeechManager::speak($settings, $text, $request->requestId) : null;
                $hasVoice = $audio !== null;
                $published = MessageManager::publish($request->requestId, $index, $last ? $index + 1 : null, $text, $audio, $actions);
                $index++;

                return $published;
            };
            self::write($request, $historyId, $npc, $settings, $publish);
            DialogueDAO::finish($request->requestId, null);
        } catch (Throwable $error) {
            $code = $error instanceof ApiError ? $error->errorCode : 'internal_error';
            Logger::exception('Dialogue', "Request {$request->requestId} failed", $error);
            MessageManager::publish($request->requestId, $index, $index + 1, '', errorCode: $code);
            DialogueDAO::finish($request->requestId, $code);
        }
    }

    /**
     * Returns a whole reply for the Test Chat page. Nothing is stored, spoken or sent to the game.
     *
     * @return array{text: string, actions: list<array{name: string}>}
     */
    public static function test(Npc $npc, string $playerName, string $text): array {
        $settings = Settings::resolve($npc);
        $id = 'test-' . bin2hex(random_bytes(8));
        $request = new DialogueRequest($id, $id, $id, $npc->gameKey(), $npc->name(), $playerName, 'text', $text, offeredActions: $settings->get('actions.allowed'));
        $reply = ['text' => '', 'actions' => []];
        self::write($request, 0, $npc, $settings, function (string $line, bool $last, array $actions) use (&$reply): bool {
            $reply = ['text' => trim("{$reply['text']} {$line}"), 'actions' => $actions];

            return true;
        });

        return $reply;
    }

    /**
     * Ends requests whose process was lost, for example in a server restart, and tells the game. Returns how many.
     */
    public static function closeLost(): int {
        $lost = DialogueDAO::lost();
        foreach ($lost as $requestId => $index) {
            MessageManager::publish((string) $requestId, $index, $index + 1, '', errorCode: 'internal_error');
            DialogueDAO::finish((string) $requestId, 'internal_error');
        }

        return count($lost);
    }

    /** Stops replies that are no longer wanted. Filters that are null match everything in the session. */
    public static function cancel(string $sessionId, ?string $npcKey, ?string $requestId, ?string $chainId): int {
        $npcId = $npcKey === null ? null : NpcDAO::idOf($npcKey);

        return $npcKey !== null && $npcId === null ? 0 : DialogueDAO::cancel($sessionId, $npcId, $requestId, $chainId);
    }

    /** Stores something that happened in the game, for one NPC or for everyone. */
    public static function recordEvent(
        string $sessionId,
        string $playerName,
        ?string $npcKey,
        ?string $npcName,
        string $text,
        ?int $gameTime,
        ?int $sessionTime
    ): void {
        Database::transaction(function () use ($sessionId, $playerName, $npcKey, $npcName, $text, $gameTime, $sessionTime): void {
            self::beginSession($sessionId, $playerName, $sessionTime ?? $gameTime);
            $npcId = $npcKey === null ? null : (int) NpcDAO::meet($npcKey, (string) $npcName)->id();
            HistoryDAO::add($sessionId, $npcId, $playerName, 'event', 'Event', $text, $gameTime);
        });
    }

    /** Remembers the session. Its first message tells when the loaded save was made; everything later is rolled back. */
    private static function beginSession(string $sessionId, string $playerName, ?int $savedAt): void {
        if (DialogueDAO::beginSession($sessionId, $playerName) && $savedAt !== null) {
            HistoryDAO::rollBack($playerName, $savedAt);
        }
    }

    /**
     * Asks the model and hands over each line. Stops the model as soon as a line is refused.
     *
     * @param Closure(string, bool, list<array{name: string}>): bool $onLine Gets the text, whether it is the last line,
     *     and the actions. Returns false when the reply is no longer wanted.
     */
    private static function write(DialogueRequest $request, int $historyId, Npc $npc, Settings $settings, Closure $onLine): void {
        $actions = array_values(array_intersect($request->offeredActions, $settings->get('actions.allowed')));
        $sections = PluginManager::promptSections($npc->name(), $request->playerName);
        $messages = PromptBuilder::build($request, $historyId, $npc, $settings, self::facts($request, $settings), $actions, $sections);
        $splitter = new ReplySplitter($settings->get('dialogue.max_lines'), $actions);
        $wanted = true;
        $emitted = false;
        $say = function (string $line, bool $last, array $actions) use ($npc, $request, $onLine): bool {
            return $onLine($line === '' ? '' : PluginManager::replyText($line, $npc->name(), $request->playerName), $last, $actions);
        };
        $ask = function (LlmDriver $driver, Connector $connector) use ($messages, $settings, $splitter, $say, &$wanted, &$emitted): void {
            $onText = function (string $text) use ($splitter, $say, &$wanted, &$emitted): bool {
                foreach ($splitter->add($text) as $line) {
                    $emitted = true;
                    $wanted = $wanted && $say($line, false, []);
                }

                return $wanted;
            };
            $driver->stream($connector, $messages, $settings->get('dialogue.max_reply_tokens'), $onText);
        };
        ConnectorManager::use('llm', $settings, $request->requestId, $ask);
        if (!$wanted) {
            return;
        }
        $lines = $splitter->finish();
        $replyActions = $splitter->actions();
        if ($lines === []) {
            if ($replyActions === [] && !$emitted) {
                throw new ApiError(502, 'llm_unavailable', 'The model sent no text.');
            }
            $lines = [''];
        }
        foreach ($lines as $number => $line) {
            $last = $number === count($lines) - 1;
            if (!$say($line, $last, $last ? $replyActions : [])) {
                return;
            }
        }
    }

    /**
     * Returns the facts the game sent, with fresh ones about the NPC when the game offers them. A game that does not
     * answer in time never stops the reply.
     *
     * @return array<string, string|int|float|bool>
     */
    private static function facts(DialogueRequest $request, Settings $settings): array {
        if (!$settings->get('dialogue.live_context') || !in_array('npc.snapshot', $request->gameMethods, true)) {
            return $request->context;
        }
        try {
            return GameRpcManager::ask('npc.snapshot', ['npc_id' => $request->npcKey]) + $request->context;
        } catch (Throwable $error) {
            Logger::exception('Dialogue', 'No live details from the game', $error, 'info');

            return $request->context;
        }
    }
}
