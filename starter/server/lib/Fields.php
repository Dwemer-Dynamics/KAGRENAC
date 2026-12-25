<?php

/**
 * Reads and checks the fields of a JSON object that came from the game or a dashboard page.
 *
 * Everything is untrusted: each reader enforces a type and a size and refuses anything else.
 */
declare(strict_types=1);

namespace Mod\Lib;

final class Fields {
    public const MAX_ID = 2147483647;

    /**
     * @param array<string, mixed> $values The decoded JSON object.
     * @param string $prefix Where the object sits in the request, for error messages, such as "npc.".
     */
    public function __construct(private readonly array $values, private readonly string $prefix = '') {
    }

    /** Tells whether the field was sent with a value. */
    public function has(string $name): bool {
        return isset($this->values[$name]);
    }

    /** Reads a required id: letters, digits and _ . : - only. */
    public function id(string $name, int $minimum = 1, int $maximum = 64): string {
        $value = $this->values[$name] ?? null;
        if (!is_string($value) || preg_match('/^[A-Za-z0-9_.:-]{' . $minimum . ',' . $maximum . '}$/D', $value) !== 1) {
            throw $this->refuse($name, "must be {$minimum}-{$maximum} characters of A-Z a-z 0-9 _ . : -");
        }

        return $value;
    }

    /** Reads an optional id, or null when it is absent. */
    public function optionalId(string $name): ?string {
        return $this->has($name) ? $this->id($name) : null;
    }

    /**
     * Reads trimmed text. Control characters are refused; line breaks and tabs are only allowed when asked for.
     */
    public function text(string $name, int $maximum, bool $required = true, bool $multiline = false): string {
        $value = $this->values[$name] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            throw $this->refuse($name, 'must be text.');
        }
        $value = trim(str_replace("\r\n", "\n", $value));
        if (preg_match($multiline ? '/[\x00-\x08\x0B-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/', $value) === 1) {
            throw $this->refuse($name, 'contains control characters.');
        }
        if (mb_strlen($value) > $maximum) {
            throw $this->refuse($name, "is longer than {$maximum} characters.");
        }
        if ($required && $value === '') {
            throw $this->refuse($name, 'is required.');
        }

        return $value;
    }

    /**
     * Reads one of a fixed set of words.
     *
     * @param list<string> $allowed
     */
    public function choice(string $name, array $allowed): string {
        $value = $this->values[$name] ?? null;
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            throw $this->refuse($name, 'must be one of: ' . implode(', ', $allowed) . '.');
        }

        return $value;
    }

    /** Reads a required whole number within a range. */
    public function integer(string $name, int $minimum, int $maximum): int {
        $value = $this->values[$name] ?? null;
        if (!is_int($value) || $value < $minimum || $value > $maximum) {
            throw $this->refuse($name, "must be a whole number from {$minimum} to {$maximum}.");
        }

        return $value;
    }

    /** Reads an optional whole number within a range, or null when it is absent. */
    public function optionalInteger(string $name, int $minimum, int $maximum): ?int {
        return $this->has($name) ? $this->integer($name, $minimum, $maximum) : null;
    }

    /** Reads a true or false value; absent means false. */
    public function boolean(string $name): bool {
        $value = $this->values[$name] ?? false;
        if (!is_bool($value)) {
            throw $this->refuse($name, 'must be true or false.');
        }

        return $value;
    }

    /** Reads a nested object; absent means an empty one. */
    public function object(string $name): self {
        $value = $this->values[$name] ?? [];
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            throw $this->refuse($name, 'must be an object.');
        }

        return new self($value, "{$this->prefix}{$name}.");
    }

    /**
     * Reads an optional list of different short names, such as actions or game methods.
     *
     * @return list<string>
     */
    public function names(string $name, int $maximumCount): array {
        $value = $this->values[$name] ?? [];
        if (!is_array($value) || !array_is_list($value) || count($value) > $maximumCount) {
            throw $this->refuse($name, "must be a list of at most {$maximumCount} names.");
        }
        foreach ($value as $item) {
            if (!is_string($item) || preg_match('/^[A-Za-z0-9_.]{1,40}$/D', $item) !== 1) {
                throw $this->refuse($name, 'contains a name that is not allowed.');
            }
        }

        return array_values(array_unique($value));
    }

    /**
     * Reads optional facts from the game: short names with a short text, number or true/false value.
     *
     * @return array<string, string|int|float|bool>
     */
    public function facts(string $name): array {
        $value = $this->values[$name] ?? [];
        if (!is_array($value) || ($value !== [] && array_is_list($value)) || count($value) > 40) {
            throw $this->refuse($name, 'must be an object with at most 40 facts.');
        }
        foreach ($value as $key => $fact) {
            if (preg_match('/^[A-Za-z0-9_ .:-]{1,64}$/D', (string) $key) !== 1 || !is_scalar($fact)
                || (is_string($fact) && (!mb_check_encoding($fact, 'UTF-8') || mb_strlen($fact) > 500))) {
                throw $this->refuse($name, 'contains a fact that is not allowed.');
            }
        }

        return $value;
    }

    /** Returns the refusal for one field, naming it by its place in the request. */
    private function refuse(string $name, string $reason): ApiError {
        return ApiError::badRequest("{$this->prefix}{$name} {$reason}");
    }
}
