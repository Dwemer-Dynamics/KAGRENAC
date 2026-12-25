<?php

/**
 * A named set of settings shared by several NPCs, such as "Guards". Exactly one profile is the default.
 */
declare(strict_types=1);

namespace Mod\Core\Entities\System;

use Doctrine\ORM\Mapping as ORM;
use Mod\Core\Entities\Base\AbstractProfile;

#[ORM\Entity]
#[ORM\Table(name: 'profiles')]
class Profile extends AbstractProfile {
    /** Returns the id once stored. */
    public function id(): ?int {
        return $this->id;
    }

    /** Returns the name shown on the dashboard. */
    public function name(): string {
        return $this->name;
    }

    /** Returns the author's note. */
    public function description(): string {
        return $this->description;
    }

    /** Tells whether NPCs without a profile use this one. */
    public function isDefault(): bool {
        return $this->isDefault;
    }

    /** Changes the name and the note. */
    public function describe(string $name, string $description): void {
        $this->name = $name;
        $this->description = $description;
    }
}
