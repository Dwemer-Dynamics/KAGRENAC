<?php

/**
 * A character of the game. The game decides its key and name; the player writes who it is.
 */
declare(strict_types=1);

namespace Mod\Core\Entities\System;

use Doctrine\ORM\Mapping as ORM;
use Mod\Core\Entities\Base\AbstractNpc;

#[ORM\Entity]
#[ORM\Table(name: 'npcs')]
class Npc extends AbstractNpc {
    /** Returns the id once stored. */
    public function id(): ?int {
        return $this->id;
    }

    /** Returns the id the game uses for this character. */
    public function gameKey(): string {
        return $this->gameKey;
    }

    /** Returns the name the game shows. */
    public function name(): string {
        return $this->name;
    }

    /** Returns the chosen profile, or null for the default one. */
    public function profile(): ?Profile {
        return $this->profile;
    }

    /** Returns who the character is. */
    public function biography(): string {
        return $this->biography;
    }

    /** Returns how the character behaves and speaks. */
    public function personality(): string {
        return $this->personality;
    }

    /** Changes what the player writes about the character. */
    public function describe(string $biography, string $personality, ?Profile $profile): void {
        $this->biography = $biography;
        $this->personality = $personality;
        $this->profile = $profile;
    }
}
