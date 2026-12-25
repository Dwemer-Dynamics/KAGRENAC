<?php

/**
 * Database columns of a connector.
 */
declare(strict_types=1);

namespace Mod\Core\Entities\Base;

use Doctrine\ORM\Mapping as ORM;

#[ORM\MappedSuperclass]
abstract class AbstractConnector {
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column]
    protected ?int $id = null;

    #[ORM\Column(type: 'text')]
    protected string $kind = '';

    #[ORM\Column(type: 'text')]
    protected string $name = '';

    #[ORM\Column(type: 'text')]
    protected string $driver = '';

    #[ORM\Column(type: 'text')]
    protected string $url = '';

    #[ORM\Column(type: 'text')]
    protected string $model = '';

    #[ORM\Column(name: 'api_key', type: 'text')]
    protected string $apiKey = '';

    #[ORM\Column(type: 'text')]
    protected string $voice = '';
}
