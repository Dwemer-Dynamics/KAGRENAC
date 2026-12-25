<?php

/**
 * Cuts a reply into spoken lines while it is still being written, and takes out the action tags.
 *
 * A finished line is held back until the next one starts, so the last line can always say that it is the last and
 * carry the actions.
 */
declare(strict_types=1);

namespace Mod\Managers\Dialogue;

final class ReplySplitter {
    // Shorter sentences are joined with the next one, because a voice sounds better with more text.
    private const MIN_LINE = 30;
    private const NARRATION = '/\*[^*]*\*/';
    private const TAG = '/\[ACTION:\s*([A-Za-z0-9_.]+)\s*\]/';

    private string $buffer = '';
    private ?string $held = null;
    private int $released = 0;

    /** @var list<string> */
    private array $actions = [];

    /** @param list<string> $allowedActions Any other action is dropped. */
    public function __construct(private readonly int $maxLines, private readonly array $allowedActions) {
    }

    /**
     * Takes the next piece of the reply and returns the lines that are now certain.
     *
     * @return list<string>
     */
    public function add(string $text): array {
        $this->buffer .= $text;
        $this->takeActions();
        $lines = [];
        // The last allowed line keeps everything that is left.
        while ($this->released + ($this->held === null ? 1 : 2) < $this->maxLines && ($line = $this->nextSentence()) !== null) {
            if ($this->held !== null) {
                $lines[] = $this->held;
                $this->released++;
            }
            $this->held = $line;
        }
        // Narration that is only half written may still turn out to be all that follows.
        if ($this->held !== null && self::clean((string) preg_replace('/\*[^*]*$/', '', $this->rest())) !== '') {
            $lines[] = $this->held;
            $this->released++;
            $this->held = null;
        }

        return $lines;
    }

    /**
     * Ends the reply and returns the remaining lines; the last one is the end of the reply.
     *
     * @return list<string>
     */
    public function finish(): array {
        $this->takeActions();
        $rest = self::clean($this->rest());
        $this->buffer = '';

        return array_values(array_filter([$this->held, $rest], fn (?string $line) => $line !== null && $line !== ''));
    }

    /**
     * Returns the first allowed action the reply used, as a list of at most one.
     *
     * @return list<array{name: string}>
     */
    public function actions(): array {
        return array_map(fn (string $name) => ['name' => $name], array_slice($this->actions, 0, 1));
    }

    /** Returns the text left in the buffer, without complete narration and without an action tag that is only half written. */
    private function rest(): string {
        return (string) preg_replace(['/\[[^\]]*$/', self::NARRATION], ['', ' '], $this->buffer);
    }

    /** Moves complete action tags out of the text. */
    private function takeActions(): void {
        $this->buffer = (string) preg_replace_callback(self::TAG, function (array $match): string {
            if (in_array($match[1], $this->allowedActions, true)) {
                $this->actions[] = $match[1];
            }

            return '';
        }, $this->buffer);
    }

    /**
     * Cuts the next full sentence from the buffer, or returns null while it is not certain that it ended.
     */
    private function nextSentence(): ?string {
        $offset = 0;
        while (preg_match('/[.!?…]+["\'”’)*]*\s/u', $this->buffer, $match, PREG_OFFSET_CAPTURE, $offset) === 1) {
            $offset = $match[0][1] + strlen($match[0][0]);
            $part = substr($this->buffer, 0, $offset);
            $line = self::clean($part);
            // An odd number of asterisks means that this sentence ends inside narration.
            if (mb_strlen($line) >= self::MIN_LINE && substr_count($part, '*') % 2 === 0) {
                $this->buffer = substr($this->buffer, $offset);

                return $line;
            }
        }

        return null;
    }

    /** Removes narration between asterisks and joins white space, so only spoken words are left. */
    private static function clean(string $text): string {
        $text = (string) preg_replace(self::NARRATION, ' ', $text);

        return trim((string) preg_replace('/[\x00-\x20\x7F]+/', ' ', str_replace('*', '', $text)));
    }
}
