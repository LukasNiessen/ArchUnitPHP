<?php

declare(strict_types=1);

namespace FixtureMetrics;

enum State
{
    case Ready;

    public function ready(): bool
    {
        return $this === self::Ready;
    }
}
