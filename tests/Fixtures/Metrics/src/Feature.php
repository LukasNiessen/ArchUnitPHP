<?php

declare(strict_types=1);

namespace FixtureMetrics;

trait Feature
{
    private int $feature = 1;

    public function feature(): int
    {
        return $this->feature;
    }
}
