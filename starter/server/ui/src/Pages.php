<?php

/**
 * Collects what each dashboard page shows. One method per page; its name is also the name of its template.
 */
declare(strict_types=1);

namespace Mod\Ui;

use Mod\Core\DbManager\Dao\ConnectorDAO;
use Mod\Core\DbManager\Dao\DialogueDAO;
use Mod\Core\DbManager\Dao\HistoryDAO;
use Mod\Core\DbManager\Dao\NpcDAO;
use Mod\Core\DbManager\Dao\ProfileDAO;
use Mod\Core\DbManager\Dao\WorkerDAO;
use Mod\Core\DbManager\Schema;
use Mod\Core\Entities\System\Npc;
use Mod\Lib\ApiError;
use Mod\Managers\Config\ConnectorManager;
use Mod\Managers\Config\Settings;
use Mod\Managers\GameRpc\GameRpcManager;
use Mod\Managers\Npc\NpcManager;
use Mod\Managers\Plugin\PluginManager;

final class Pages {
    public const ROUTES = [
        '/' => 'home',
        '/npcs' => 'npcs',
        '/npcs/{id:[1-9][0-9]{0,8}}' => 'npc',
        '/conversations' => 'conversations',
        '/chat' => 'chat',
        '/connectors' => 'connectors',
        '/settings' => 'settings',
        '/profiles' => 'profiles',
        '/profiles/{id:[1-9][0-9]{0,8}}' => 'profile',
        '/status' => 'status',
        '/activity' => 'activity',
        '/plugins' => 'plugins',
    ];
    private const MAX_ROWS = 200;

    /**
     * @param array<string, mixed> $query
     * @param array<string, string> $path Values taken from the address.
     */
    public function __construct(private readonly array $query, private readonly array $path) {
    }

    /** Home: what is left to set up, and whether everything runs. */
    public function home(): array {
        $settings = Settings::resolve();
        $driver = fn (string $kind): string => ConnectorDAO::find($settings->get("connector.{$kind}") ?? 0)?->driver() ?? 'mock';

        return [
            'model_ready' => $driver('llm') !== 'mock',
            'voice_ready' => $settings->get('voice.enabled') && $driver('tts') !== 'mock',
            'game_seen' => DialogueDAO::recent(1) !== [],
            'game' => GameRpcManager::connection(),
            'npcs' => NpcDAO::search('', 6),
        ];
    }

    /** NPCs: everyone the player has met. */
    public function npcs(): array {
        $search = trim((string) ($this->query['q'] ?? ''));

        return ['search' => $search, 'npcs' => NpcDAO::search($search, self::MAX_ROWS), 'limit' => self::MAX_ROWS];
    }

    /** NPC editor: who the NPC is and the settings only this NPC has. */
    public function npc(): array {
        $npc = NpcManager::get((int) $this->path['id']);
        $profile = $npc->profile() ?? ProfileDAO::all()[0];

        return [
            'npc' => $npc,
            'has_portrait' => NpcDAO::portrait((int) $npc->id()) !== null,
            'profiles' => ProfileDAO::all(),
            'groups' => Settings::editor('npc', (int) $profile->id(), (int) $npc->id()),
            'connectors' => $this->connectorNames(),
            'history' => HistoryDAO::page((int) $npc->id(), 30),
        ];
    }

    /** Conversations: what was said, newest first. */
    public function conversations(): array {
        $npc = $this->chosenNpc();

        return [
            'npc' => $npc,
            'npcs' => NpcDAO::search('', self::MAX_ROWS),
            'history' => HistoryDAO::page($npc?->id(), self::MAX_ROWS),
            'limit' => self::MAX_ROWS,
        ];
    }

    /** Test Chat: talk to an NPC without the game. */
    public function chat(): array {
        return ['npc' => $this->chosenNpc(), 'npcs' => NpcDAO::search('', self::MAX_ROWS)];
    }

    /** Connectors: the saved AI services of each kind. */
    public function connectors(): array {
        $settings = Settings::resolve();

        return [
            'kinds' => ConnectorManager::KINDS,
            'drivers' => array_map(fn (array $drivers) => array_map(fn (array $driver) => $driver['label'], $drivers), ConnectorManager::DRIVERS),
            'connectors' => array_map(ConnectorDAO::ofKind(...), array_combine(array_keys(ConnectorManager::KINDS), array_keys(ConnectorManager::KINDS))),
            'used' => array_combine(
                array_keys(ConnectorManager::KINDS),
                array_map(fn (string $kind) => $settings->get("connector.{$kind}"), array_keys(ConnectorManager::KINDS))
            ),
        ];
    }

    /** Global Settings: what applies to every NPC. */
    public function settings(): array {
        return ['groups' => Settings::editor('global', 0, 0), 'connectors' => $this->connectorNames()];
    }

    /** Profiles: named sets of settings. */
    public function profiles(): array {
        return ['profiles' => ProfileDAO::all()];
    }

    /** Profile editor. */
    public function profile(): array {
        $profile = ProfileDAO::find((int) $this->path['id']) ?? throw ApiError::notFound('This profile does not exist any more.');

        return [
            'profile' => $profile,
            'groups' => Settings::editor('profile', (int) $profile->id(), 0),
            'connectors' => $this->connectorNames(),
        ];
    }

    /** Status: whether every part of the server runs. */
    public function status(): array {
        return [
            'version' => trim((string) file_get_contents(__DIR__ . '/../../VERSION')),
            'php' => PHP_VERSION,
            'schema' => Schema::versions(),
            'game' => GameRpcManager::connection(),
            'workers' => WorkerDAO::runs(),
        ];
    }

    /** Activity: recent requests and calls to AI services, without their text. */
    public function activity(): array {
        return ['requests' => DialogueDAO::recent(50), 'calls' => ConnectorDAO::recentCalls(100)];
    }

    /** Plugins: what is installed, with its settings. */
    public function plugins(): array {
        $plugins = PluginManager::all();
        foreach ($plugins as $id => $plugin) {
            foreach ($plugin['settings'] as $index => $setting) {
                $plugins[$id]['settings'][$index]['value'] = PluginManager::settingValue($id, $setting);
            }
        }

        return ['plugins' => $plugins, 'permissions' => PluginManager::PERMISSIONS];
    }

    /** Returns the NPC chosen with ?npc=, or null. */
    private function chosenNpc(): ?Npc {
        $id = (string) ($this->query['npc'] ?? '');

        return ctype_digit($id) && strlen($id) < 10 ? NpcDAO::find((int) $id) : null;
    }

    /**
     * Returns the names of all connectors by kind and id, for the choices in settings forms.
     *
     * @return array<string, array<int, string>>
     */
    private function connectorNames(): array {
        $names = [];
        foreach (array_keys(ConnectorManager::KINDS) as $kind) {
            $names[$kind] = [];
            foreach (ConnectorDAO::ofKind($kind) as $connector) {
                $names[$kind][(int) $connector->id()] = $connector->name();
            }
        }

        return $names;
    }
}
