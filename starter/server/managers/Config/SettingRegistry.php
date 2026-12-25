<?php

/**
 * Every setting the server knows. Add one here and it appears on the Settings, Profile and NPC pages by itself.
 */
declare(strict_types=1);

namespace Mod\Managers\Config;

final class SettingRegistry {
    // Types: connector, text (one line), long_text, number, toggle, names (list of short names).
    // "global_only" settings can not differ between profiles or NPCs.
    private const SETTINGS = [
        'connector.llm' => ['group' => 'AI Services', 'label' => 'Language Model', 'type' => 'connector', 'kind' => 'llm', 'default' => null,
            'help' => 'Writes what NPCs say.'],
        'connector.tts' => ['group' => 'AI Services', 'label' => 'Voice Service', 'type' => 'connector', 'kind' => 'tts', 'default' => null,
            'help' => 'Speaks the lines.'],
        'connector.stt' => ['group' => 'AI Services', 'label' => 'Speech Recognition', 'type' => 'connector', 'kind' => 'stt', 'default' => null,
            'help' => 'Turns your voice into text.', 'global_only' => true],
        'dialogue.system_prompt' => ['group' => 'Dialogue', 'label' => 'Roleplay Instructions', 'type' => 'long_text', 'max' => 4000,
            'default' => 'You are {npc}, a character in a video game, talking to {player}. Stay in character. Answer in one to three short'
                . ' spoken sentences. Write only the words you say: no narration, no formatting and no name in front.',
            'help' => '{npc} and {player} are replaced with the names.'],
        'dialogue.knowledge' => ['group' => 'Dialogue', 'label' => 'World Knowledge', 'type' => 'long_text', 'max' => 8000, 'default' => '',
            'help' => 'Facts about the world that these NPCs know.'],
        'dialogue.history_lines' => ['group' => 'Dialogue', 'label' => 'Remembered Lines', 'type' => 'number', 'min' => 0, 'max' => 60, 'default' => 12,
            'help' => 'How many recent lines the model sees.'],
        'dialogue.max_lines' => ['group' => 'Dialogue', 'label' => 'Lines Per Reply', 'type' => 'number', 'min' => 1, 'max' => 8, 'default' => 3,
            'help' => 'A reply is spoken in up to this many parts. The first part starts before the rest is written.'],
        'dialogue.max_reply_tokens' => ['group' => 'Dialogue', 'label' => 'Reply Length (Tokens)', 'type' => 'number',
            'min' => 30, 'max' => 2000, 'default' => 300,
            'help' => 'The most a model may write for one reply. Models that think first need more.'],
        'dialogue.live_context' => ['group' => 'Dialogue', 'label' => 'Ask The Game For Details', 'type' => 'toggle', 'default' => true,
            'help' => 'Before each reply, asks the game about the NPC, if the game mod supports it.'],
        'actions.allowed' => ['group' => 'Actions', 'label' => 'Allowed Actions', 'type' => 'names', 'default' => [],
            'help' => 'Names of the actions NPCs may use, separated by commas. The game mod must offer them too.'],
        'voice.enabled' => ['group' => 'Voice', 'label' => 'Spoken Voice', 'type' => 'toggle', 'default' => false,
            'help' => 'Speaks lines aloud. When off, lines are text only.'],
        'voice.name' => ['group' => 'Voice', 'label' => 'Voice Name', 'type' => 'text', 'max' => 200, 'default' => '',
            'help' => 'As the voice service calls it. Empty uses the default voice of the connector.'],
        'memory.enabled' => ['group' => 'Memory', 'label' => 'Long-Term Memory', 'type' => 'toggle', 'default' => false, 'global_only' => true,
            'help' => 'Summarizes older conversations in the background, using the language model of each NPC.'],
        'memory.interval_lines' => ['group' => 'Memory', 'label' => 'Lines Per Summary', 'type' => 'number',
            'min' => 10, 'max' => 60, 'default' => 20, 'global_only' => true,
            'help' => 'How many older lines one summary covers.'],
    ];

    /**
     * Returns the settings that may be stored for a scope: global, profile or npc.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function forScope(string $scope): array {
        return $scope === 'global'
            ? self::SETTINGS
            : array_filter(self::SETTINGS, fn (array $setting) => !($setting['global_only'] ?? false));
    }

    /**
     * Returns the value of every setting nobody changed.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array {
        return array_column(array_map(
            fn (string $name) => [$name, self::SETTINGS[$name]['default']],
            array_keys(self::SETTINGS)
        ), 1, 0);
    }
}
