<?php

/**
 * A saved AI service: which driver talks to it, where it is, and its key. The key never leaves the server.
 */
declare(strict_types=1);

namespace Mod\Core\Entities\System;

use Doctrine\ORM\Mapping as ORM;
use Mod\Core\Entities\Base\AbstractConnector;

#[ORM\Entity]
#[ORM\Table(name: 'connectors')]
class Connector extends AbstractConnector {
    /**
     * @param string $kind llm, tts or stt. It never changes.
     */
    public function __construct(string $kind) {
        $this->kind = $kind;
    }

    /** Returns the id once stored. */
    public function id(): ?int {
        return $this->id;
    }

    /** Returns llm, tts or stt. */
    public function kind(): string {
        return $this->kind;
    }

    /** Returns the name shown on the dashboard. */
    public function name(): string {
        return $this->name;
    }

    /** Returns the driver's name; the wrapper of its kind knows the class. */
    public function driver(): string {
        return $this->driver;
    }

    /** Returns the full address requests go to. */
    public function url(): string {
        return $this->url;
    }

    /** Returns the model name the service expects. */
    public function model(): string {
        return $this->model;
    }

    /** Returns the key. For drivers only: never send it to a browser, a log or the game. */
    public function apiKey(): string {
        return $this->apiKey;
    }

    /** Returns the voice NPCs have without their own; only voice services use it. */
    public function voice(): string {
        return $this->voice;
    }

    /** Changes everything but the key. */
    public function describe(string $name, string $driver, string $url, string $model, string $voice): void {
        $this->name = $name;
        $this->driver = $driver;
        $this->url = $url;
        $this->model = $model;
        $this->voice = $voice;
    }

    /** Replaces the key; empty text removes it. */
    public function changeApiKey(string $apiKey): void {
        $this->apiKey = $apiKey;
    }
}
