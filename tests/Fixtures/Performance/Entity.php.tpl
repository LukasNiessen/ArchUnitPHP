<?php

declare(strict_types=1);

namespace Bench\Domain;

use Shared\Record;

final readonly class Entity{{index}} implements Record
{
    public function __construct(private int $value)
    {
    }

    public function id(): int
    {
        return $this->value;
    }
}
