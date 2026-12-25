<?php

/**
 * What a plugin may see and use while one of its hooks runs. Plugins never need anything else from the server.
 */
declare(strict_types=1);

namespace Mod\Managers\Plugin;

use Mod\Core\DbManager\Dao\PluginDAO;
use Mod\Managers\GameRpc\GameRpcManager;
use RuntimeException;

final class PluginContext {
    /** @param array<string, mixed> $manifest The plugin's plugin.json. */
    public function __construct(
        private readonly array $manifest,
        public readonly string $npcName,
        public readonly string $playerName
    ) {
    }

    /** Returns one of the plugin's settings from its page. */
    public function setting(string $name): string {
        foreach ($this->manifest['settings'] as $setting) {
            if ($setting['name'] === $name) {
                return PluginDAO::read($this->manifest['id'], "setting.{$name}") ?? $setting['default'];
            }
        }
        throw new RuntimeException("plugin.json has no setting \"{$name}\".");
    }

    /** Returns something the plugin saved, or null. */
    public function read(string $name): mixed {
        return PluginDAO::read($this->manifest['id'], "data.{$name}");
    }

    /** Saves something for later. */
    public function write(string $name, mixed $value): void {
        PluginDAO::write($this->manifest['id'], "data.{$name}", $value);
    }

    /**
     * Asks the game one of the questions in docs/protocol.md. Needs the permission read_game.
     *
     * @return array<string, string|int|float|bool>
     */
    public function askGame(string $method, array $params): array {
        if (!in_array('read_game', $this->manifest['permissions'], true)) {
            throw new RuntimeException('plugin.json does not ask for the permission read_game.');
        }

        return GameRpcManager::ask($method, $params);
    }
}
