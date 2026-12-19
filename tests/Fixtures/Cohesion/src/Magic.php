<?php

declare(strict_types=1);

namespace FixtureCohesion;

final class Magic
{
    private int $value = 1;

    public function __get(string $property): int
    {
        return $this->value;
    }

    public function read(): int
    {
        return $this->value;
    }
}
