<?php

/**
 * Database columns of an NPC.
 */
declare(strict_types=1);

namespace Mod\Core\Entities\Base;

use Doctrine\ORM\Mapping as ORM;
use Mod\Core\Entities\System\Profile;

#[ORM\MappedSuperclass]
abstract class AbstractNpc {
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column]
    protected ?int $id = null;

    #[ORM\Column(name: 'game_key', type: 'text')]
    protected string $gameKey = '';

    #[ORM\Column(type: 'text')]
    protected string $name = '';

    #[ORM\ManyToOne(targetEntity: Profile::class)]
    #[ORM\JoinColumn(name: 'profile_id', nullable: true)]
    protected ?Profile $profile = null;

    #[ORM\Column(type: 'text')]
    protected string $biography = '';

    #[ORM\Column(type: 'text')]
    protected string $personality = '';
}
