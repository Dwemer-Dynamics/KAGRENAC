<?php

/**
 * What a plugin can do. A plugin's plugin.php returns an object of a class that extends this one and overrides the
 * hooks its plugin.json lists.
 */
declare(strict_types=1);

namespace Mod\Managers\Plugin;

abstract class Plugin {
    /** Returns text to add to the instructions for the model, or empty text. Runs before every reply: keep it fast. */
    public function promptSection(PluginContext $context): string {
        return '';
    }

    /** Returns a line as it should be shown and spoken. Runs for every line: keep it fast. */
    public function replyText(string $text, PluginContext $context): string {
        return $text;
    }

    /** Runs in the background after the player heard a line, so it may take its time. It can run twice after a crash. */
    public function dialogueHeard(string $text, PluginContext $context): void {
    }
}
