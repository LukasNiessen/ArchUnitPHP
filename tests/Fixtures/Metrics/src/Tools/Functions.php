<?php

declare(strict_types=1);

namespace FixtureMetrics\Tools;

function helper(): \Closure
{
    return fn (): int => 1;
}

if (true) {
    function conditional(): int
    {
        return 2;
    }
}
