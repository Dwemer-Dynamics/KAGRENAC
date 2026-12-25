<?php

/**
 * Example plugin: adds one instruction for every NPC and counts heard lines. Copy it to start your own.
 */
declare(strict_types=1);

use Mod\Managers\Plugin\Plugin;
use Mod\Managers\Plugin\PluginContext;

return new class extends Plugin {
    /** Adds the style from the plugin's settings. */
    public function promptSection(PluginContext $context): string {
        return $context->setting('style');
    }

    /** Counts the line. */
    public function dialogueHeard(string $text, PluginContext $context): void {
        $context->write('heard', (int) $context->read('heard') + 1);
    }
};
