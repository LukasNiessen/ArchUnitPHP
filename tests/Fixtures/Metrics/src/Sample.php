<?php

declare(strict_types=1);

namespace FixtureMetrics;

final class Sample implements Contract
{
    use Feature;

    private int $first = 1;
    private int $second = 2;

    public function __construct(public int $promoted)
    {
    }

    public function get(): int
    {
        $closure = function (): int {
            return $this->first;
        };
        $arrow = fn (): int => $this->second;
        $anonymous = new class () {
            public int $value = 3;

            public function value(): int
            {
                return $this->value;
            }
        };

        return $closure() + $arrow() + $anonymous->value();
    }
}
