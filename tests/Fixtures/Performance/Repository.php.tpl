<?php

declare(strict_types=1);

namespace Bench\Infrastructure;

use Bench\Application\Service{{index}};
use Bench\Domain\Entity{{index}};

final readonly class Repository{{index}}
{
    public function __construct(private Service{{index}} $service)
    {
    }

    public function label(int $id): string
    {
        return $this->service->label(new Entity{{index}}($id));
    }
}
