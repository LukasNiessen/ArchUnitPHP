<?php

declare(strict_types=1);

namespace FixtureCohesion;

final class CallChain
{
    private int $value = 1;

    public function first(): int
    {
        return $this->read();
    }

    public function second(): int
    {
        return $this->value;
    }

    private function read(): int
    {
        return $this->value;
    }
}
