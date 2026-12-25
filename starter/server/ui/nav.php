<?php

/**
 * The menus of the top bar. Add a page here and in ui/src/Pages.php; every page then shows it.
 *
 * Capitalize each word in labels. Emoji belong here only, never in headings, buttons or tabs.
 */
declare(strict_types=1);

return [
    ['key' => 'roleplay', 'label' => 'Roleplay', 'icon' => '🎭', 'items' => [
        ['key' => 'npcs', 'label' => 'NPCs', 'icon' => '👥', 'href' => '/npcs'],
        ['key' => 'conversations', 'label' => 'Conversations', 'icon' => '💬', 'href' => '/conversations'],
        ['key' => 'chat', 'label' => 'Test Chat', 'icon' => '🧪', 'href' => '/chat'],
    ]],
    ['key' => 'settings', 'label' => 'Settings', 'icon' => '⚙️', 'items' => [
        ['key' => 'connectors', 'label' => 'Connectors', 'icon' => '🔌', 'href' => '/connectors'],
        ['key' => 'global', 'label' => 'Global Settings', 'icon' => '🌐', 'href' => '/settings'],
        ['key' => 'profiles', 'label' => 'Profiles', 'icon' => '📁', 'href' => '/profiles'],
    ]],
    ['key' => 'control', 'label' => 'Control Panel', 'icon' => '🛠️', 'items' => [
        ['key' => 'status', 'label' => 'Status', 'icon' => '🩺', 'href' => '/status'],
        ['key' => 'activity', 'label' => 'Activity', 'icon' => '📈', 'href' => '/activity'],
        ['key' => 'plugins', 'label' => 'Plugins', 'icon' => '🧩', 'href' => '/plugins'],
    ]],
];
