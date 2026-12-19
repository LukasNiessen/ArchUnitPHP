<?php

declare(strict_types=1);

namespace FixtureCohesion;

final class Partial
{
    private static int $shared = 2;

    public function __construct(private int $a, private int $b)
    {
    }

    public function readA(): int
    {
        return $this->a + $this->a;
    }

    public function writeA(int $value): void
    {
        $this->a = $value;
    }

    public function readB(): int
    {
        return $this->b + self::$shared;
    }

    public static function shared(): int
    {
        return self::$shared;
    }
}
