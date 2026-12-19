<?php

declare(strict_types=1);

namespace FixtureCohesion;

final class Coherent
{
    private int $x = 0;
    private int $y = 0;

    public function read(): int
    {
        return $this->x + $this->y;
    }

    public function write(int $value): void
    {
        $this->x = $value;
        $this->y = $value;
    }
}
