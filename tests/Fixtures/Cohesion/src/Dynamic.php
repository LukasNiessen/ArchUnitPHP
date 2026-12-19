<?php

declare(strict_types=1);

namespace FixtureCohesion;

final class Dynamic
{
    private int $value = 1;

    public function read(string $property): int
    {
        return $this->{$property};
    }

    public function compute(): int
    {
        return $this->unknown();
    }
}
