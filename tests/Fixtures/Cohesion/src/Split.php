<?php

declare(strict_types=1);

namespace FixtureCohesion;

final class Split
{
    private int $first = 1;
    private int $second = 2;

    public function first(): int
    {
        return $this->first;
    }

    public function second(): int
    {
        return $this->second;
    }
}
