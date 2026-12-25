<?php

/**
 * Database columns of a profile.
 */
declare(strict_types=1);

namespace Mod\Core\Entities\Base;

use Doctrine\ORM\Mapping as ORM;

#[ORM\MappedSuperclass]
abstract class AbstractProfile {
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column]
    protected ?int $id = null;

    #[ORM\Column(type: 'text')]
    protected string $name = '';

    #[ORM\Column(type: 'text')]
    protected string $description = '';

    #[ORM\Column(name: 'is_default')]
    protected bool $isDefault = false;
}
