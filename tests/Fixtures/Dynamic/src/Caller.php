<?php

declare(strict_types=1);

namespace Fixture\Dynamic;

final class Caller
{
    public function run(string $className, callable $factory): object
    {
        $instance = new $className();
        $factory();

        return $instance;
    }
}
