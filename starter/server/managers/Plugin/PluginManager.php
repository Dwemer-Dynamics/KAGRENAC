<?php

/**
 * Finds the plugins in plugins/, runs the hooks of those that are on, and turns off one that keeps failing.
 *
 * A plugin runs with the same rights as the server. Permissions tell the player what it uses; they do not lock it in.
 */
declare(strict_types=1);

namespace Mod\Managers\Plugin;

use Closure;
use Mod\Core\DbManager\Dao\PluginDAO;
use Mod\Core\DbManager\Database;
use Mod\Lib\ApiError;
use Mod\Lib\Fields;
use Mod\Lib\Logger;
use RuntimeException;
use Throwable;

final class PluginManager {
    public const API = 1;
    public const PERMISSIONS = ['read_game' => 'Asks the game about NPCs and the player'];
    private const HOOKS = ['prompt_section', 'reply_text', 'dialogue_heard'];
    private const FOLDER = __DIR__ . '/../../plugins';
    private const MAX_FAILURES = 5;
    private const MAX_ATTEMPTS = 3;

    /** @var array<string, Plugin> Plugins already loaded in this process. */
    private static array $loaded = [];

    /**
     * Returns every plugin folder with its manifest and state, by plugin id. A broken manifest is listed with its error.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array {
        $states = PluginDAO::states();
        $plugins = [];
        foreach ((array) glob(self::FOLDER . '/*/plugin.json') as $file) {
            $id = basename(dirname($file));
            $state = $states[$id] ?? ['enabled' => false, 'failures' => 0, 'disabled_reason' => ''];
            try {
                $plugins[$id] = self::manifest($id) + $state + ['error' => ''];
            } catch (Throwable $error) {
                $broken = ['id' => $id, 'name' => $id, 'version' => '', 'description' => '', 'hooks' => [], 'permissions' => [], 'settings' => []];
                $plugins[$id] = ['enabled' => false, 'error' => $error->getMessage()] + $broken + $state;
            }
        }

        return $plugins;
    }

    /** Turns a plugin on or off and stores its settings. Loading it first shows a broken plugin at once. */
    public static function save(string $id, bool $enabled, Fields $settings): void {
        $plugin = self::all()[$id] ?? throw ApiError::notFound('This plugin is not installed any more.');
        if ($enabled) {
            if ($plugin['error'] !== '') {
                throw ApiError::badRequest('This plugin can not start: ' . $plugin['error']);
            }
            try {
                self::load($id);
            } catch (Throwable $error) {
                throw ApiError::badRequest('This plugin can not start: ' . $error->getMessage());
            }
        }
        $values = [];
        foreach ($plugin['settings'] as $setting) {
            if ($settings->has($setting['name'])) {
                $values["setting.{$setting['name']}"] = $settings->text($setting['name'], 2000, false, true);
            }
        }
        Database::transaction(function () use ($id, $enabled, $values): void {
            PluginDAO::setEnabled($id, $enabled);
            foreach ($values as $name => $value) {
                PluginDAO::write($id, $name, $value);
            }
        });
    }

    /** Returns the settings of a plugin as the player set them. */
    public static function settingValue(string $id, array $setting): string {
        return PluginDAO::read($id, "setting.{$setting['name']}") ?? $setting['default'];
    }

    /**
     * Collects what plugins add to the instructions for the model.
     *
     * @return list<string>
     */
    public static function promptSections(string $npcName, string $playerName): array {
        $sections = [];
        self::each('prompt_section', $npcName, $playerName, function (Plugin $plugin, PluginContext $context) use (&$sections): void {
            $sections[] = mb_substr(trim($plugin->promptSection($context)), 0, 4000);
        });

        return array_values(array_filter($sections));
    }

    /** Lets plugins change a line. A plugin can not remove a line completely. */
    public static function replyText(string $text, string $npcName, string $playerName): string {
        self::each('reply_text', $npcName, $playerName, function (Plugin $plugin, PluginContext $context) use (&$text): void {
            $changed = trim($plugin->replyText($text, $context));
            $text = $changed === '' ? $text : mb_substr($changed, 0, 4000);
        });

        return $text;
    }

    /**
     * Stores an event for every plugin that wants to know about heard lines.
     *
     * @param array{npc: string, player: string, text: string} $event
     */
    public static function queueHeard(array $event): void {
        foreach (self::all() as $id => $plugin) {
            if ($plugin['enabled'] && in_array('dialogue_heard', $plugin['hooks'], true)) {
                PluginDAO::queueEvent($id, 'dialogue_heard', $event);
            }
        }
    }

    /** Runs one stored event. Returns whether there was one. An event that keeps failing is given up. */
    public static function runNextEvent(): bool {
        $event = PluginDAO::takeEvent();
        if ($event === null) {
            return false;
        }
        if ($event['attempts'] > self::MAX_ATTEMPTS) {
            // Earlier attempts ended the whole process, so they could not remove it.
            PluginDAO::deleteEvent($event['id']);

            return true;
        }
        $payload = $event['payload'];
        $handled = self::run($event['plugin_id'], $payload['npc'], $payload['player'], function (Plugin $plugin, PluginContext $context) use ($payload): void {
            $plugin->dialogueHeard($payload['text'], $context);
        });
        if ($handled || $event['attempts'] >= self::MAX_ATTEMPTS) {
            PluginDAO::deleteEvent($event['id']);
        }

        return true;
    }

    /**
     * Runs a hook of every plugin that is on and lists it.
     *
     * @param Closure(Plugin, PluginContext): void $hook
     */
    private static function each(string $name, string $npcName, string $playerName, Closure $hook): void {
        foreach (self::all() as $id => $plugin) {
            if ($plugin['enabled'] && in_array($name, $plugin['hooks'], true)) {
                self::run($id, $npcName, $playerName, $hook);
            }
        }
    }

    /**
     * Runs one hook. A failure is logged and counted, never passed on; too many in a row turn the plugin off.
     *
     * @param Closure(Plugin, PluginContext): void $hook
     */
    private static function run(string $id, string $npcName, string $playerName, Closure $hook): bool {
        try {
            $hook(self::load($id), new PluginContext(self::manifest($id), $npcName, $playerName));
            PluginDAO::recordResult($id, true);

            return true;
        } catch (Throwable $error) {
            Logger::exception('Plugin', "{$id} failed", $error);
            if (PluginDAO::recordResult($id, false) >= self::MAX_FAILURES) {
                $reason = 'Turned off after failing ' . self::MAX_FAILURES . ' times in a row: ' . mb_substr($error->getMessage(), 0, 200);
                PluginDAO::setEnabled($id, false, $reason);
            }

            return false;
        }
    }

    /** Loads a plugin's code, once per process. */
    private static function load(string $id): Plugin {
        if (!isset(self::$loaded[$id])) {
            $plugin = require self::FOLDER . "/{$id}/plugin.php";
            if (!$plugin instanceof Plugin) {
                throw new RuntimeException('plugin.php must return an object that extends Plugin.');
            }
            self::$loaded[$id] = $plugin;
        }

        return self::$loaded[$id];
    }

    /**
     * Reads and checks a plugin.json.
     *
     * @return array{id: string, name: string, version: string, description: string, hooks: list<string>,
     *     permissions: list<string>, settings: list<array{name: string, label: string, default: string}>}
     */
    private static function manifest(string $id): array {
        if (preg_match('/^[a-z][a-z0-9-]{1,40}$/D', $id) !== 1) {
            throw new RuntimeException('The folder name may only hold a-z, 0-9 and -.');
        }
        $manifest = json_decode((string) file_get_contents(self::FOLDER . "/{$id}/plugin.json"), true);
        if (!is_array($manifest) || ($manifest['id'] ?? null) !== $id) {
            throw new RuntimeException('plugin.json is not valid or its id is not the folder name.');
        }
        if (($manifest['api'] ?? null) !== self::API) {
            throw new RuntimeException('This plugin was made for another version of the plugin system.');
        }
        $fields = new Fields($manifest, 'plugin.json ');
        $result = [
            'id' => $id,
            'name' => $fields->text('name', 80),
            'version' => $fields->text('version', 20),
            'description' => $fields->text('description', 400, false),
            'hooks' => $fields->names('hooks', 10),
            'permissions' => $fields->names('permissions', 10),
            'settings' => [],
        ];
        $unknown = [...array_diff($result['hooks'], self::HOOKS), ...array_diff($result['permissions'], array_keys(self::PERMISSIONS))];
        if ($unknown !== []) {
            throw new RuntimeException('plugin.json uses unknown names: ' . implode(', ', $unknown) . '.');
        }
        foreach ((array) ($manifest['settings'] ?? []) as $setting) {
            $setting = new Fields((array) $setting, 'plugin.json setting ');
            $result['settings'][] = [
                'name' => $setting->id('name', 1, 40),
                'label' => $setting->text('label', 80),
                'default' => $setting->text('default', 2000, false, true),
            ];
        }

        return $result;
    }
}
